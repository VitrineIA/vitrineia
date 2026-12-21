<?php

declare(strict_types=1);

namespace Modules\Integration\Application\Command;

use Modules\Integration\Application\Port\CommerceMirror;
use Modules\Integration\Application\Port\EcommercePlatform;
use Modules\Integration\Application\Port\IntegrationQueue;
use Modules\Integration\Application\Port\PageRequest;
use Modules\Integration\Application\Port\PlatformAccess;
use Modules\Integration\Application\Port\PlatformFailure;
use Modules\Integration\Application\Port\PlatformFailureKind;
use Modules\Integration\Application\Port\ResourcePage;
use Modules\Integration\Application\Port\TokenCipher;
use Modules\Integration\Domain\ImportRun;
use Modules\Integration\Domain\Repository\ImportRunRepository;
use Modules\Integration\Domain\Repository\StoreConnectionRepository;
use Modules\Integration\Domain\StoreConnection;
use Modules\Integration\Domain\ValueObject\ConnectionStatus;
use Modules\Integration\Domain\ValueObject\FailureReason;
use Modules\Integration\Domain\ValueObject\ImportRunId;
use Modules\Integration\Domain\ValueObject\ImportStage;
use Modules\Integration\Domain\ValueObject\ImportStatus;
use Modules\Shared\Application\CommandHandler;
use Modules\Shared\Application\EventDispatcher;
use Modules\Shared\Application\EventDispatchingHandler;
use Modules\Shared\Application\TransactionManager;
use Modules\Shared\Domain\Clock;

/**
 * Fetches one page outside the transaction, then stores it together with the new cursor and the next message.
 * If anything stops in between, the same step runs again and nothing is duplicated.
 */
final class RunImportStepHandler extends EventDispatchingHandler implements CommandHandler
{
    public function __construct(
        private readonly ImportRunRepository $runs,
        private readonly StoreConnectionRepository $connections,
        private readonly EcommercePlatform $platform,
        private readonly CommerceMirror $mirror,
        private readonly TokenCipher $cipher,
        private readonly IntegrationQueue $queue,
        private readonly TransactionManager $transaction,
        private readonly Clock $clock,
        EventDispatcher $dispatcher,
    ) {
        parent::__construct($dispatcher);
    }

    public function handle(RunImportStep $command): void
    {
        $run = $this->runs->findById(ImportRunId::fromString($command->runId));
        $connection = null === $run ? null : $this->connections->findById($run->connectionId);
        if (null === $run || null === $connection || !$run->isAtStep($command->step)) {
            return;
        }

        $page = null;
        $failure = null;
        if (null !== $connection->encryptedToken) {
            try {
                $token = $this->cipher->decrypt($connection->storeId, $connection->encryptedToken)
                    ?? throw new PlatformFailure(PlatformFailureKind::AccessRefused, 'The stored token cannot be decrypted.');
                $page = $this->fetch(new PlatformAccess($connection->externalStoreId, $token), $run);
            } catch (PlatformFailure $exception) {
                $failure = $exception;
            }
        }

        $this->transaction->run(function () use ($command, $run, $page, $failure): void {
            $connection = $this->connections->lock($run->connectionId);
            $run = $this->runs->lock($run->id);
            if (null === $connection || null === $run || !$run->isAtStep($command->step)) {
                return;
            }
            if (!$connection->isActive()) {
                $run->cancel($this->clock->now());
                $this->runs->save($run);

                return;
            }

            $delay = null === $failure ? $this->store($connection, $run, $page) : $this->recover($connection, $run, $failure);
            $this->runs->save($run);
            $this->connections->save($connection);
            if (ImportStatus::Running === $run->status) {
                $this->queue->importStep($run->id, $run->step, $delay);
            }
            $this->dispatchEvents($connection);
        });
    }

    private function fetch(PlatformAccess $access, ImportRun $run): ?ResourcePage
    {
        if (ImportStage::Webhooks === $run->stage) {
            $this->platform->ensureWebhooks($access);

            return null;
        }

        return $this->platform->fetchPage($access, PageRequest::from($run));
    }

    /** @return int milliseconds to wait before the next step */
    private function store(StoreConnection $connection, ImportRun $run, ?ResourcePage $page): int
    {
        $now = $this->clock->now();
        $connection->startImporting($now);
        if (null === $page) {
            $run->advanceStage($now);

            return 0;
        }

        $this->mirror->save($connection->storeId, $page->items);
        $run->advancePage($page->hasNextPage, $now);
        if (ImportStatus::Completed === $run->status) {
            $connection->markSynchronized($run->startedAt, $now);
        }

        return $page->pauseMilliseconds;
    }

    /** @return int milliseconds to wait before the next step */
    private function recover(StoreConnection $connection, ImportRun $run, PlatformFailure $failure): int
    {
        $now = $this->clock->now();
        $refusal = match ($failure->kind) {
            PlatformFailureKind::AccessRefused => FailureReason::AccessRevoked,
            PlatformFailureKind::PaymentRequired => FailureReason::PaymentRequired,
            default => null,
        };
        if (null !== $refusal) {
            $run->fail($now);
            $connection->fail($refusal, $now);

            return 0;
        }
        if (PlatformFailureKind::RateLimited === $failure->kind) {
            $run->requeue($now);

            return max(1000, $failure->retryAfterMilliseconds);
        }
        // The platform does not document the status it uses for "too many results", so any refusal of a wide period counts.
        $mayBeTooWide = \in_array($failure->kind, [PlatformFailureKind::TooManyResults, PlatformFailureKind::Rejected], true);
        if ($mayBeTooWide && ImportStage::Webhooks !== $run->stage && $run->canNarrowWindow()) {
            $run->narrowWindow($now);

            return 0;
        }

        $seconds = $run->retryLater($now);
        // A failed routine check does not alarm the merchant: the data is there and the next hour tries again.
        if (null === $seconds && ConnectionStatus::Synchronized !== $connection->status) {
            $connection->fail(FailureReason::ProviderUnavailable, $now);
        }

        return 1000 * ($seconds ?? 0);
    }
}
