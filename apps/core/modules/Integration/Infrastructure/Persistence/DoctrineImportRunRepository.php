<?php

declare(strict_types=1);

namespace Modules\Integration\Infrastructure\Persistence;

use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Modules\Integration\Domain\ImportRun;
use Modules\Integration\Domain\Repository\ImportRunRepository;
use Modules\Integration\Domain\ValueObject\ConnectionId;
use Modules\Integration\Domain\ValueObject\ImportRunId;

final readonly class DoctrineImportRunRepository implements ImportRunRepository
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function nextIdentity(): ImportRunId
    {
        return ImportRunId::generate();
    }

    public function save(ImportRun $run): void
    {
        $this->entityManager->persist($run);
        $this->entityManager->flush();
    }

    public function findById(ImportRunId $id): ?ImportRun
    {
        return $this->entityManager->find(ImportRun::class, $id);
    }

    public function lock(ImportRunId $id): ?ImportRun
    {
        return $this->entityManager->find(ImportRun::class, $id, LockMode::PESSIMISTIC_WRITE);
    }

    public function findLatest(ConnectionId $connectionId): ?ImportRun
    {
        // The identity is a UUID v7, which sorts by creation time.
        return $this->entityManager->getRepository(ImportRun::class)->findOneBy(['connectionId' => $connectionId], ['id' => 'DESC']);
    }
}
