<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Port;

use Modules\Shared\Domain\StoreId;

/**
 * Gateway (ACL) para dados de loja, que pertencem ao contexto Store.
 */
interface StoreDirectory
{
    public function find(StoreId $storeId): ?StoreSummary;

    /**
     * @param list<StoreId> $storeIds
     *
     * @return array<string, StoreSummary> indexado pelo UUID da loja
     */
    public function findMany(array $storeIds): array;
}
