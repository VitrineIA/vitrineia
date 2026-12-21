<?php

declare(strict_types=1);

namespace Modules\Integration\Infrastructure\Services;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Modules\Integration\Application\Port\CommerceMirror;
use Modules\Integration\Application\Port\CustomerSnapshot;
use Modules\Integration\Application\Port\OrderSnapshot;
use Modules\Integration\Application\Port\ProductSnapshot;
use Modules\Shared\Domain\Clock;
use Modules\Shared\Domain\StoreId;
use Modules\Shared\Infrastructure\Persistence\Dates;

/**
 * Atomic upserts in plain SQL: bulk data without invariants, where the version check must happen in the database (ADR 0014).
 */
final readonly class DbalCommerceMirror implements CommerceMirror
{
    public function __construct(private Connection $connection, private Clock $clock)
    {
    }

    public function save(StoreId $storeId, array $items): void
    {
        foreach ($items as $item) {
            match (true) {
                $item instanceof CustomerSnapshot => $this->saveCustomer($storeId, $item),
                $item instanceof ProductSnapshot => $this->saveProduct($storeId, $item),
                $item instanceof OrderSnapshot => $this->saveOrder($storeId, $item),
            };
        }
    }

    public function eraseCustomer(StoreId $storeId, string $customerId, array $orderIds = []): void
    {
        $this->connection->executeStatement(
            'INSERT INTO integration_erased_customers (store_uuid, external_id, erased_at) VALUES (:store, :customer, :now)
             ON CONFLICT (store_uuid, external_id) DO NOTHING',
            ['store' => $storeId->value, 'customer' => $customerId, 'now' => Dates::toDatabase($this->clock->now())],
        );
        $this->connection->delete('integration_customers', ['store_uuid' => $storeId->value, 'external_id' => $customerId]);
        $this->connection->delete('integration_data_requests', ['store_uuid' => $storeId->value, 'customer_external_id' => $customerId]);
        $this->connection->update('integration_orders', ['customer_external_id' => null], ['store_uuid' => $storeId->value, 'customer_external_id' => $customerId]);
        if ([] !== $orderIds) {
            $this->connection->executeStatement(
                'UPDATE integration_orders SET customer_external_id = NULL WHERE store_uuid = :store AND external_id IN (:orders)',
                ['store' => $storeId->value, 'orders' => $orderIds],
                ['orders' => ArrayParameterType::STRING],
            );
        }
    }

    public function eraseStore(StoreId $storeId): void
    {
        foreach (['integration_orders', 'integration_customers', 'integration_products', 'integration_erased_customers', 'integration_data_requests', 'integration_authorization_states'] as $table) {
            $this->connection->delete($table, ['store_uuid' => $storeId->value]);
        }
    }

    public function counts(StoreId $storeId): array
    {
        /** @var array{customers: int, products: int, orders: int} $counts */
        $counts = array_map(intval(...), (array) $this->connection->fetchAssociative(
            'SELECT (SELECT COUNT(*) FROM integration_customers WHERE store_uuid = :store) AS customers,
                    (SELECT COUNT(*) FROM integration_products WHERE store_uuid = :store) AS products,
                    (SELECT COUNT(*) FROM integration_orders WHERE store_uuid = :store) AS orders',
            ['store' => $storeId->value],
        ));

        return $counts;
    }

    private function saveCustomer(StoreId $storeId, CustomerSnapshot $customer): void
    {
        $this->connection->executeStatement(
            'INSERT INTO integration_customers (store_uuid, external_id, name, email, phone, external_created_at, external_updated_at)
             SELECT :store, :id, :name, :email, :phone, :created, :updated
             WHERE NOT EXISTS (SELECT 1 FROM integration_erased_customers WHERE store_uuid = :store AND external_id = :id)
             ON CONFLICT (store_uuid, external_id) DO UPDATE SET
                name = excluded.name, email = excluded.email, phone = excluded.phone, external_updated_at = excluded.external_updated_at
             WHERE integration_customers.external_updated_at <= excluded.external_updated_at',
            [
                'store' => $storeId->value,
                'id' => $customer->externalId,
                'name' => $customer->name,
                'email' => $customer->email,
                'phone' => $customer->phone,
                'created' => Dates::toDatabase($customer->createdAt),
                'updated' => Dates::toDatabase($customer->updatedAt),
            ],
        );
    }

    private function saveProduct(StoreId $storeId, ProductSnapshot $product): void
    {
        $this->connection->executeStatement(
            'INSERT INTO integration_products (store_uuid, external_id, name, external_created_at, external_updated_at)
             VALUES (:store, :id, :name, :created, :updated)
             ON CONFLICT (store_uuid, external_id) DO UPDATE SET name = excluded.name, external_updated_at = excluded.external_updated_at
             WHERE integration_products.external_updated_at <= excluded.external_updated_at',
            [
                'store' => $storeId->value,
                'id' => $product->externalId,
                'name' => $product->name,
                'created' => Dates::toDatabase($product->createdAt),
                'updated' => Dates::toDatabase($product->updatedAt),
            ],
        );
    }

    /** An order anonymized once stays anonymous, whatever the platform sends later. */
    private function saveOrder(StoreId $storeId, OrderSnapshot $order): void
    {
        $this->connection->executeStatement(
            'INSERT INTO integration_orders (store_uuid, external_id, customer_external_id, number, status, payment_status, total, currency,
                                             paid_at, cancelled_at, lines, external_created_at, external_updated_at)
             VALUES (:store, :id,
                     (SELECT CAST(:customer AS VARCHAR) WHERE NOT EXISTS (
                        SELECT 1 FROM integration_erased_customers WHERE store_uuid = :store AND external_id = :customer)),
                     :number, :status, :payment, :total, :currency, :paid, :cancelled, :lines, :created, :updated)
             ON CONFLICT (store_uuid, external_id) DO UPDATE SET
                customer_external_id = CASE WHEN integration_orders.customer_external_id IS NULL THEN NULL ELSE excluded.customer_external_id END,
                status = excluded.status, payment_status = excluded.payment_status, total = excluded.total, currency = excluded.currency,
                paid_at = excluded.paid_at, cancelled_at = excluded.cancelled_at, lines = excluded.lines, external_updated_at = excluded.external_updated_at
             WHERE integration_orders.external_updated_at <= excluded.external_updated_at',
            [
                'store' => $storeId->value,
                'id' => $order->externalId,
                'customer' => $order->customerId,
                'number' => $order->number,
                'status' => $order->status,
                'payment' => $order->paymentStatus,
                'total' => $order->total,
                'currency' => $order->currency,
                'paid' => Dates::toDatabaseOrNull($order->paidAt),
                'cancelled' => Dates::toDatabaseOrNull($order->cancelledAt),
                'lines' => json_encode($order->lines, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE),
                'created' => Dates::toDatabase($order->createdAt),
                'updated' => Dates::toDatabase($order->updatedAt),
            ],
        );
    }
}
