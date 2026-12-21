<?php

declare(strict_types=1);

namespace Modules\Integration\Application\Port;

use Modules\Shared\Domain\StoreId;

/**
 * Local copy of what the platform says. Writes never replace a newer version nor bring back an erased customer.
 * Call it with the store's connection locked.
 */
interface CommerceMirror
{
    /** @param list<CustomerSnapshot|ProductSnapshot|OrderSnapshot> $items */
    public function save(StoreId $storeId, array $items): void;

    /**
     * Deletes the customer and unlinks the orders, which stay as anonymous sales.
     *
     * @param list<string> $orderIds orders the platform asked to anonymize, besides those already linked
     */
    public function eraseCustomer(StoreId $storeId, string $customerId, array $orderIds = []): void;

    public function eraseStore(StoreId $storeId): void;

    /** @return array{customers: int, products: int, orders: int} */
    public function counts(StoreId $storeId): array;
}
