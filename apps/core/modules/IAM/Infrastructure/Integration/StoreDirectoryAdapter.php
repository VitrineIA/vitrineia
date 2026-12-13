<?php

declare(strict_types=1);

namespace Modules\IAM\Infrastructure\Integration;

use Modules\IAM\Application\Port\StoreDirectory;
use Modules\IAM\Application\Port\StoreSummary;
use Modules\Shared\Domain\StoreId;
use Modules\Store\Infrastructure\Integration\Dto\StoreData;
use Modules\Store\Infrastructure\Integration\StoreApi;

/**
 * Anti-Corruption Layer: traduz a Integration API do contexto Store para o modelo do IAM.
 */
final readonly class StoreDirectoryAdapter implements StoreDirectory
{
    public function __construct(private StoreApi $stores)
    {
    }

    public function find(StoreId $storeId): ?StoreSummary
    {
        $store = $this->stores->find($storeId->value);

        return null === $store ? null : self::map($store);
    }

    public function findMany(array $storeIds): array
    {
        $result = [];
        foreach ($this->stores->findMany(array_map(static fn (StoreId $id) => $id->value, $storeIds)) as $store) {
            $result[$store->id] = self::map($store);
        }

        return $result;
    }

    private static function map(StoreData $store): StoreSummary
    {
        return new StoreSummary($store->id, $store->name, $store->slug);
    }
}
