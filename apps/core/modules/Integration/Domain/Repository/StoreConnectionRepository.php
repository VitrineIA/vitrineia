<?php

declare(strict_types=1);

namespace Modules\Integration\Domain\Repository;

use Modules\Integration\Domain\StoreConnection;
use Modules\Integration\Domain\ValueObject\ConnectionId;
use Modules\Shared\Domain\StoreId;

interface StoreConnectionRepository
{
    public function nextIdentity(): ConnectionId;

    public function save(StoreConnection $connection): void;

    public function findById(ConnectionId $id): ?StoreConnection;

    public function findByStore(StoreId $storeId): ?StoreConnection;

    /** @return list<StoreConnection> more than one only if the store moved between VitrineIA stores */
    public function findByExternalStore(string $externalStoreId): array;

    /** @return list<StoreId> active stores, except those that only a new authorization can fix */
    public function storesToReconcile(): array;

    /**
     * Reloads the connection and locks it until the end of the transaction. Every write to the store's
     * imported data goes through this lock, so an erasure and an import never interleave.
     */
    public function lock(ConnectionId $id): ?StoreConnection;

    public function remove(StoreConnection $connection): void;
}
