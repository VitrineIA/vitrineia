<?php

declare(strict_types=1);

namespace Modules\Store\Domain\Repository;

use Modules\Shared\Domain\StoreId;
use Modules\Store\Domain\Store;

interface StoreRepository
{
    public function nextIdentity(): StoreId;

    public function save(Store $store): void;

    public function findById(StoreId $id): ?Store;

    /**
     * @param list<StoreId> $ids
     *
     * @return list<Store>
     */
    public function findMany(array $ids): array;

    public function slugExists(string $slug): bool;
}
