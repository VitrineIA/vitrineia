<?php

declare(strict_types=1);

namespace Modules\Integration\Infrastructure\Persistence;

use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Modules\Integration\Domain\Repository\StoreConnectionRepository;
use Modules\Integration\Domain\StoreConnection;
use Modules\Integration\Domain\ValueObject\ConnectionId;
use Modules\Integration\Domain\ValueObject\FailureReason;
use Modules\Shared\Domain\StoreId;

final readonly class DoctrineStoreConnectionRepository implements StoreConnectionRepository
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function nextIdentity(): ConnectionId
    {
        return ConnectionId::generate();
    }

    public function save(StoreConnection $connection): void
    {
        $this->entityManager->persist($connection);
        $this->entityManager->flush();
    }

    public function findById(ConnectionId $id): ?StoreConnection
    {
        return $this->entityManager->find(StoreConnection::class, $id);
    }

    public function findByStore(StoreId $storeId): ?StoreConnection
    {
        return $this->entityManager->getRepository(StoreConnection::class)->findOneBy(['storeId' => $storeId]);
    }

    public function findByExternalStore(string $externalStoreId): array
    {
        return $this->entityManager->getRepository(StoreConnection::class)
            ->findBy(['platform' => StoreConnection::NUVEMSHOP, 'externalStoreId' => $externalStoreId], ['connectedAt' => 'ASC']);
    }

    public function storesToReconcile(): array
    {
        $rows = $this->entityManager->getConnection()->fetchFirstColumn(
            'SELECT store_uuid FROM integration_connections
             WHERE encrypted_token IS NOT NULL AND (failure_reason IS NULL OR failure_reason <> :revoked)
             ORDER BY last_synchronized_at NULLS FIRST',
            ['revoked' => FailureReason::AccessRevoked->value],
        );

        return array_map(static fn (mixed $storeId) => StoreId::fromString((string) $storeId), $rows);
    }

    public function lock(ConnectionId $id): ?StoreConnection
    {
        return $this->entityManager->find(StoreConnection::class, $id, LockMode::PESSIMISTIC_WRITE);
    }

    public function remove(StoreConnection $connection): void
    {
        $this->entityManager->remove($connection);
        $this->entityManager->flush();
    }
}
