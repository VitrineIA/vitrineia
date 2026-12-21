<?php

declare(strict_types=1);

namespace Modules\Integration\Application\Support;

use Modules\Integration\Application\Port\IntegrationQueue;
use Modules\Integration\Domain\ImportRun;
use Modules\Integration\Domain\Repository\ImportRunRepository;
use Modules\Integration\Domain\StoreConnection;
use Modules\Integration\Domain\ValueObject\ImportMode;
use Modules\Integration\Domain\ValueObject\ImportStatus;
use Modules\Shared\Domain\Clock;

/**
 * Decides which import run a connection needs now. Call it inside a transaction with the connection locked.
 */
final readonly class ImportScheduler
{
    /** Longer than the longest wait between attempts: past this, the chain of messages was lost. */
    private const string STALLED_AFTER = '-20 minutes';
    /** Goes back this far so that a change missed by one run is caught by the following ones. */
    private const string OVERLAP = '-24 hours';

    public function __construct(
        private ImportRunRepository $runs,
        private IntegrationQueue $queue,
        private Clock $clock,
    ) {
    }

    /** New authorization: whatever was running used the old token. */
    public function restart(StoreConnection $connection): void
    {
        $now = $this->clock->now();
        $latest = $this->latest($connection);
        if (null !== $latest && ImportStatus::Running === $latest->status) {
            $latest->fail($now);
            $this->runs->save($latest);
        }
        $this->resumeOrStart($connection, $latest, $now);
    }

    /** Safe to repeat: leaves a healthy run alone and rescues one that stopped. */
    public function ensure(StoreConnection $connection): void
    {
        $now = $this->clock->now();
        $latest = $this->latest($connection);
        if (null !== $latest && ImportStatus::Running === $latest->status) {
            if ($latest->updatedAt < $now->modify(self::STALLED_AFTER)) {
                $latest->requeue($now);
                $this->enqueue($latest);
            }

            return;
        }
        $this->resumeOrStart($connection, $latest, $now);
    }

    /** The first import continues from where it stopped; after that, only what changed matters. */
    private function resumeOrStart(StoreConnection $connection, ?ImportRun $latest, \DateTimeImmutable $now): void
    {
        if (null === $connection->lastSynchronizedAt && null !== $latest && ImportStatus::Failed === $latest->status) {
            $latest->resume($now);
            $this->enqueue($latest);

            return;
        }

        $initial = null === $connection->lastSynchronizedAt;
        $this->enqueue(ImportRun::start(
            $this->runs->nextIdentity(),
            $connection->id,
            $connection->storeId,
            $initial ? ImportMode::Initial : ImportMode::Reconciliation,
            // One day of slack: the platform may date a record slightly before the store itself.
            $initial ? $connection->externalCreatedAt->modify('-1 day') : $connection->lastSynchronizedAt->modify(self::OVERLAP),
            $now,
        ));
    }

    private function latest(StoreConnection $connection): ?ImportRun
    {
        $latest = $this->runs->findLatest($connection->id);

        return null === $latest ? null : $this->runs->lock($latest->id);
    }

    private function enqueue(ImportRun $run): void
    {
        $this->runs->save($run);
        $this->queue->importStep($run->id, $run->step);
    }
}
