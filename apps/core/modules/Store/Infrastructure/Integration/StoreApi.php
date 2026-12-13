<?php

declare(strict_types=1);

namespace Modules\Store\Infrastructure\Integration;

use Modules\Shared\Domain\Identity;
use Modules\Shared\Domain\StoreId;
use Modules\Store\Domain\Repository\StoreRepository;
use Modules\Store\Domain\Store;
use Modules\Store\Infrastructure\Integration\Dto\StoreData;

/**
 * API pública do contexto Store para outros bounded contexts.
 */
final readonly class StoreApi
{
    public function __construct(private StoreRepository $stores)
    {
    }

    public function find(string $storeId): ?StoreData
    {
        if (!Identity::isValid($storeId)) {
            return null;
        }
        $store = $this->stores->findById(StoreId::fromString($storeId));

        return null === $store ? null : self::map($store);
    }

    /**
     * @param list<string> $storeIds
     *
     * @return list<StoreData>
     */
    public function findMany(array $storeIds): array
    {
        $ids = array_values(array_map(StoreId::fromString(...), array_filter($storeIds, Identity::isValid(...))));

        return array_map(self::map(...), $this->stores->findMany($ids));
    }

    private static function map(Store $store): StoreData
    {
        return new StoreData($store->id->value, $store->name, $store->slug);
    }
}
