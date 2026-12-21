<?php

declare(strict_types=1);

namespace Tests\Unit\Integration\Domain;

use Modules\Integration\Domain\ImportRun;
use Modules\Integration\Domain\ValueObject\ConnectionId;
use Modules\Integration\Domain\ValueObject\ImportMode;
use Modules\Integration\Domain\ValueObject\ImportRunId;
use Modules\Integration\Domain\ValueObject\ImportStage;
use Modules\Integration\Domain\ValueObject\ImportStatus;
use Modules\Shared\Domain\StoreId;
use PHPUnit\Framework\TestCase;

final class ImportRunTest extends TestCase
{
    private \DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->now = new \DateTimeImmutable('2026-12-21 12:00 UTC');
    }

    private function newRun(string $periodStart = '2026-12-01 UTC'): ImportRun
    {
        return ImportRun::start(ImportRunId::generate(), ConnectionId::generate(), StoreId::generate(), ImportMode::Initial, new \DateTimeImmutable($periodStart), $this->now);
    }

    public function test_goes_through_every_stage_and_completes(): void
    {
        $run = $this->newRun();
        $stages = [];
        while (ImportStatus::Running === $run->status) {
            $stages[] = $run->stage;
            $run->advancePage(false, $this->now);
        }

        self::assertSame(ImportStage::cases(), $stages);
        self::assertSame(ImportStatus::Completed, $run->status);
        self::assertSame(100, $run->progress());
    }

    public function test_every_change_invalidates_the_previous_step(): void
    {
        $run = $this->newRun();
        $run->advanceStage($this->now);
        $step = $run->step;
        self::assertTrue($run->isAtStep($step));

        $run->advancePage(true, $this->now);
        self::assertFalse($run->isAtStep($step));
        self::assertSame(2, $run->page);
    }

    public function test_narrowed_windows_cover_the_whole_period_without_gaps(): void
    {
        $run = $this->newRun();
        $run->advanceStage($this->now);
        $run->narrowWindow($this->now);
        $run->narrowWindow($this->now);

        $end = $run->periodStart;
        while (ImportStage::Customers === $run->stage) {
            self::assertEquals($end, $run->windowStart);
            self::assertGreaterThan($run->windowStart, $run->windowEnd);
            $end = $run->windowEnd;
            $run->advancePage(false, $this->now);
        }
        self::assertEquals($run->periodEnd, $end);
    }

    public function test_window_has_a_minimum_size(): void
    {
        $run = $this->newRun('2026-12-21 11:00 UTC');

        self::assertFalse($run->canNarrowWindow());
        $this->expectException(\LogicException::class);
        $run->narrowWindow($this->now);
    }

    public function test_gives_up_after_the_maximum_attempts_and_resumes_at_the_same_page(): void
    {
        $run = $this->newRun();
        $run->advanceStage($this->now);
        $run->advancePage(true, $this->now);
        $waits = [];
        do {
            $waits[] = $wait = $run->retryLater($this->now);
        } while (null !== $wait);

        self::assertSame([10, 30, 90, 270, 810, null], $waits);
        self::assertSame(ImportStatus::Failed, $run->status);

        $run->resume($this->now);
        self::assertSame(ImportStatus::Running, $run->status);
        self::assertSame([ImportStage::Customers, 2, 0], [$run->stage, $run->page, $run->attempts]);
    }

    public function test_only_a_failed_run_resumes(): void
    {
        $this->expectException(\LogicException::class);
        $this->newRun()->resume($this->now);
    }
}
