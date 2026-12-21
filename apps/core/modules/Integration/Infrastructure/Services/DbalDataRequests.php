<?php

declare(strict_types=1);

namespace Modules\Integration\Infrastructure\Services;

use Doctrine\DBAL\Connection;
use Modules\Integration\Application\Port\DataRequests;
use Modules\Integration\Application\View\DataRequestView;
use Modules\Shared\Domain\Clock;
use Modules\Shared\Domain\StoreId;
use Modules\Shared\Infrastructure\Persistence\Dates;
use Ramsey\Uuid\Uuid;

final readonly class DbalDataRequests implements DataRequests
{
    public function __construct(private Connection $connection, private Clock $clock)
    {
    }

    public function register(StoreId $storeId, string $externalRequestId, string $customerId): void
    {
        $this->connection->executeStatement(
            'INSERT INTO integration_data_requests (uuid, store_uuid, external_request_id, customer_external_id, requested_at)
             VALUES (:uuid, :store, :request, :customer, :now) ON CONFLICT (store_uuid, external_request_id) DO NOTHING',
            [
                'uuid' => Uuid::uuid7()->toString(),
                'store' => $storeId->value,
                'request' => $externalRequestId,
                'customer' => $customerId,
                'now' => Dates::toDatabase($this->clock->now()),
            ],
        );
    }

    public function list(StoreId $storeId): array
    {
        return array_map(
            static fn (array $row) => new DataRequestView((string) $row['uuid'], (string) $row['customer_external_id'], Dates::fromDatabase((string) $row['requested_at'])),
            $this->connection->fetchAllAssociative(
                'SELECT uuid, customer_external_id, requested_at FROM integration_data_requests WHERE store_uuid = :store ORDER BY requested_at DESC LIMIT 100',
                ['store' => $storeId->value],
            ),
        );
    }

    public function export(StoreId $storeId, string $requestId): ?array
    {
        $customerId = Uuid::isValid($requestId) ? $this->connection->fetchOne(
            'SELECT customer_external_id FROM integration_data_requests WHERE store_uuid = :store AND uuid = :request',
            ['store' => $storeId->value, 'request' => $requestId],
        ) : false;
        if (false === $customerId) {
            return null;
        }

        $parameters = ['store' => $storeId->value, 'customer' => (string) $customerId];
        $customer = $this->connection->fetchAssociative(
            'SELECT external_id AS id, name, email, phone, external_created_at AS "createdAt" FROM integration_customers
             WHERE store_uuid = :store AND external_id = :customer',
            $parameters,
        );
        $orders = $this->connection->fetchAllAssociative(
            'SELECT external_id AS id, number, status, payment_status AS "paymentStatus", total, currency, paid_at AS "paidAt",
                    external_created_at AS "createdAt", lines
             FROM integration_orders WHERE store_uuid = :store AND customer_external_id = :customer ORDER BY external_created_at',
            $parameters,
        );

        return [
            'customer' => false === $customer ? null : $customer,
            'orders' => array_map(static fn (array $order) => ['lines' => json_decode((string) $order['lines'], true, 8, \JSON_THROW_ON_ERROR)] + $order, $orders),
        ];
    }
}
