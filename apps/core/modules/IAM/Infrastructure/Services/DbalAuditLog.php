<?php

declare(strict_types=1);

namespace Modules\IAM\Infrastructure\Services;

use Doctrine\DBAL\Connection;
use Modules\IAM\Application\Port\AuditEntry;
use Modules\IAM\Application\Port\AuditLog;
use Modules\IAM\Domain\ValueObject\UserId;
use Modules\Shared\Application\RequestContext;
use Modules\Shared\Domain\Clock;
use Modules\Shared\Domain\PaginatedResult;
use Modules\Shared\Domain\StoreId;
use Modules\Shared\Infrastructure\Persistence\Dates;
use Ramsey\Uuid\Uuid;

final readonly class DbalAuditLog implements AuditLog
{
    public function __construct(
        private Connection $connection,
        private Clock $clock,
        private RequestContext $request,
    ) {
    }

    public function record(string $action, ?StoreId $storeId, ?UserId $actorId, ?string $targetId, array $metadata = []): void
    {
        $this->connection->insert('iam_audit_events', [
            'uuid' => Uuid::uuid7()->toString(),
            'store_uuid' => $storeId?->value,
            'actor_uuid' => $actorId?->value,
            'action' => $action,
            'target_id' => $targetId,
            'metadata' => json_encode((object) $metadata, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE),
            'ip' => $this->request->ip(),
            'user_agent' => $this->request->userAgent(),
            'occurred_at' => Dates::toDatabase($this->clock->now()),
        ]);
    }

    public function listForStore(StoreId $storeId, int $page, int $perPage): PaginatedResult
    {
        $total = (int) $this->connection->fetchOne('SELECT COUNT(*) FROM iam_audit_events WHERE store_uuid = :s', ['s' => $storeId->value]);
        $rows = $this->connection->fetchAllAssociative(
            'SELECT * FROM iam_audit_events WHERE store_uuid = :s ORDER BY occurred_at DESC, id DESC LIMIT :limit OFFSET :offset',
            ['s' => $storeId->value, 'limit' => $perPage, 'offset' => ($page - 1) * $perPage],
            ['limit' => \Doctrine\DBAL\ParameterType::INTEGER, 'offset' => \Doctrine\DBAL\ParameterType::INTEGER],
        );

        $items = array_map(static function (array $row): AuditEntry {
            /** @var array<string, mixed> $metadata */
            $metadata = json_decode((string) $row['metadata'], true, 8, \JSON_THROW_ON_ERROR);

            return new AuditEntry(
                (string) $row['uuid'],
                (string) $row['action'],
                null !== $row['actor_uuid'] ? (string) $row['actor_uuid'] : null,
                null !== $row['target_id'] ? (string) $row['target_id'] : null,
                $metadata,
                null !== $row['ip'] ? (string) $row['ip'] : null,
                null !== $row['user_agent'] ? (string) $row['user_agent'] : null,
                Dates::fromDatabase((string) $row['occurred_at']),
            );
        }, $rows);

        return new PaginatedResult($items, $total, $page, $perPage);
    }
}
