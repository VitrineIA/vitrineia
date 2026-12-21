<?php

declare(strict_types=1);

namespace Modules\Integration\Domain;

use Modules\Integration\Domain\ValueObject\ConnectionId;
use Modules\Integration\Domain\ValueObject\ImportMode;
use Modules\Integration\Domain\ValueObject\ImportRunId;
use Modules\Integration\Domain\ValueObject\ImportStage;
use Modules\Integration\Domain\ValueObject\ImportStatus;
use Modules\Shared\Domain\AggregateRoot;
use Modules\Shared\Domain\Identity;
use Modules\Shared\Domain\StoreId;

/**
 * One pass over the platform's data, page by page. The cursor (stage, window and page) is what makes it resumable.
 *
 * Objects are `private(set)`, not `readonly`: locking the row makes the ORM set them again.
 */
final class ImportRun extends AggregateRoot
{
    /** The platform refuses queries with more results than this. */
    public const int MAXIMUM_RESULTS = 10_000;
    public const int MAXIMUM_ATTEMPTS = 6;
    private const int MINIMUM_WINDOW_SECONDS = 3600;

    private function __construct(
        public private(set) ImportRunId $id,
        public private(set) ConnectionId $connectionId,
        public private(set) StoreId $storeId,
        public readonly ImportMode $mode,
        public private(set) ImportStatus $status,
        public private(set) ImportStage $stage,
        public private(set) \DateTimeImmutable $periodStart,
        public private(set) \DateTimeImmutable $periodEnd,
        public private(set) \DateTimeImmutable $windowStart,
        public private(set) \DateTimeImmutable $windowEnd,
        public private(set) int $page,
        /** Grows on every change. A queued message only counts if it carries the current step. */
        public private(set) int $step,
        public private(set) int $attempts,
        public private(set) \DateTimeImmutable $startedAt,
        public private(set) ?\DateTimeImmutable $finishedAt,
        public private(set) \DateTimeImmutable $updatedAt,
    ) {
    }

    public static function start(
        ImportRunId $id,
        ConnectionId $connectionId,
        StoreId $storeId,
        ImportMode $mode,
        \DateTimeImmutable $periodStart,
        \DateTimeImmutable $now,
    ): self {
        $start = min($periodStart, $now);

        return new self($id, $connectionId, $storeId, $mode, ImportStatus::Running, ImportStage::Webhooks, $start, $now, $start, $now, 1, 1, 0, $now, null, $now);
    }

    public function id(): Identity
    {
        return $this->id;
    }

    public function isAtStep(int $step): bool
    {
        return ImportStatus::Running === $this->status && $step === $this->step;
    }

    public function advanceStage(\DateTimeImmutable $now): void
    {
        $next = $this->stage->next();
        if (null === $next) {
            $this->finish(ImportStatus::Completed, $now);

            return;
        }
        $this->stage = $next;
        $this->windowStart = $this->periodStart;
        $this->windowEnd = $this->periodEnd;
        $this->page = 1;
        $this->moved($now);
    }

    /** The current page is stored: go to the next page, the next window or the next stage. */
    public function advancePage(bool $hasNextPage, \DateTimeImmutable $now): void
    {
        if ($hasNextPage) {
            ++$this->page;
            $this->moved($now);

            return;
        }
        if ($this->windowEnd >= $this->periodEnd) {
            $this->advanceStage($now);

            return;
        }
        // The window that just worked suggests the size of the next one; it doubles to recover from a busy period.
        $length = 2 * $this->windowSeconds();
        $this->windowStart = $this->windowEnd;
        $this->windowEnd = min($this->periodEnd, $this->windowStart->modify("+{$length} seconds"));
        $this->page = 1;
        $this->moved($now);
    }

    public function canNarrowWindow(): bool
    {
        return $this->windowSeconds() > self::MINIMUM_WINDOW_SECONDS;
    }

    /** Too many results in the window: ask for half of it. */
    public function narrowWindow(\DateTimeImmutable $now): void
    {
        if (!$this->canNarrowWindow()) {
            throw new \LogicException('The import window is already at its minimum size.');
        }
        $half = max(self::MINIMUM_WINDOW_SECONDS, intdiv($this->windowSeconds(), 2));
        $this->windowEnd = $this->windowStart->modify("+{$half} seconds");
        $this->page = 1;
        $this->moved($now);
    }

    /** @return int|null seconds to wait before the next attempt, or null when it gave up */
    public function retryLater(\DateTimeImmutable $now): ?int
    {
        $attempts = $this->attempts + 1;
        if ($attempts >= self::MAXIMUM_ATTEMPTS) {
            $this->attempts = $attempts;
            $this->finish(ImportStatus::Failed, $now);

            return null;
        }
        $this->moved($now);
        $this->attempts = $attempts;

        return 10 * 3 ** ($attempts - 1);
    }

    /** Same page, new message: rate limit or a chain of messages that got lost. */
    public function requeue(\DateTimeImmutable $now): void
    {
        $attempts = $this->attempts;
        $this->moved($now);
        $this->attempts = $attempts;
    }

    /** Continues a failed run from where it stopped. */
    public function resume(\DateTimeImmutable $now): void
    {
        if (ImportStatus::Failed !== $this->status) {
            throw new \LogicException('Only a failed import can be resumed.');
        }
        $this->status = ImportStatus::Running;
        $this->finishedAt = null;
        $this->moved($now);
    }

    public function fail(\DateTimeImmutable $now): void
    {
        $this->finish(ImportStatus::Failed, $now);
    }

    public function cancel(\DateTimeImmutable $now): void
    {
        $this->finish(ImportStatus::Cancelled, $now);
    }

    /** Share of the import already done, from 0 to 100, estimated by the period covered. */
    public function progress(): int
    {
        if (ImportStatus::Completed === $this->status) {
            return 100;
        }
        $stages = [ImportStage::Customers, ImportStage::Products, ImportStage::Orders];
        $finished = array_search($this->stage, $stages, true);
        if (false === $finished) {
            return 0;
        }
        $covered = $this->windowStart->getTimestamp() - $this->periodStart->getTimestamp();
        $period = max(1, $this->periodEnd->getTimestamp() - $this->periodStart->getTimestamp());

        return (int) floor(100 * ($finished + $covered / $period) / \count($stages));
    }

    private function moved(\DateTimeImmutable $now): void
    {
        ++$this->step;
        $this->attempts = 0;
        $this->updatedAt = $now;
    }

    private function finish(ImportStatus $status, \DateTimeImmutable $now): void
    {
        $this->status = $status;
        $this->finishedAt = $now;
        ++$this->step;
        $this->updatedAt = $now;
    }

    private function windowSeconds(): int
    {
        return max(1, $this->windowEnd->getTimestamp() - $this->windowStart->getTimestamp());
    }
}
