<?php

declare(strict_types=1);

namespace Modules\Store\Infrastructure\Persistence;

use Doctrine\ORM\EntityManagerInterface;
use Modules\Shared\Domain\StoreId;
use Modules\Store\Domain\Repository\StoreRepository;
use Modules\Store\Domain\Store;

final readonly class DoctrineStoreRepository implements StoreRepository
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function nextIdentity(): StoreId
    {
        return StoreId::generate();
    }

    public function save(Store $store): void
    {
        $this->entityManager->persist($store);
        $this->entityManager->flush();
    }

    public function findById(StoreId $id): ?Store
    {
        return $this->entityManager->find(Store::class, $id);
    }

    public function findMany(array $ids): array
    {
        if ([] === $ids) {
            return [];
        }

        // Consultas com IN recebem as strings do UUID (o tipo store_id aceita os dois formatos).
        return $this->entityManager->getRepository(Store::class)->findBy(['id' => array_map(static fn (StoreId $id) => $id->value, $ids)]);
    }

    public function slugExists(string $slug): bool
    {
        return $this->entityManager->getRepository(Store::class)->count(['slug' => $slug]) > 0;
    }
}
