<?php

declare(strict_types=1);

namespace Modules\Store\Infrastructure\Persistence;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Modules\Shared\Domain\StoreId;
use Modules\Shared\Infrastructure\Persistence\Dates;
use Modules\Shared\Infrastructure\Persistence\Reflector;
use Modules\Store\Domain\Repository\StoreRepository;
use Modules\Store\Domain\Store;

final readonly class DbalStoreRepository implements StoreRepository
{
    public function __construct(private Connection $db)
    {
    }

    public function nextIdentity(): StoreId
    {
        return StoreId::generate();
    }

    public function save(Store $store): void
    {
        $this->db->executeStatement(
            'INSERT INTO store_stores (uuid, name, slug, created_by, created_at, updated_at)
             VALUES (:uuid, :name, :slug, :created_by, :created, :updated)
             ON CONFLICT (uuid) DO UPDATE SET name = EXCLUDED.name, updated_at = EXCLUDED.updated_at',
            [
                'uuid' => $store->id->value,
                'name' => $store->name,
                'slug' => $store->slug,
                'created_by' => $store->createdBy,
                'created' => Dates::toDb($store->createdAt),
                'updated' => Dates::toDb($store->updatedAt),
            ],
        );
    }

    public function findById(StoreId $id): ?Store
    {
        $row = $this->db->fetchAssociative('SELECT * FROM store_stores WHERE uuid = :id', ['id' => $id->value]);

        return false === $row ? null : $this->hydrate($row);
    }

    public function findMany(array $ids): array
    {
        if ([] === $ids) {
            return [];
        }

        return array_map($this->hydrate(...), $this->db->fetchAllAssociative(
            'SELECT * FROM store_stores WHERE uuid IN (:ids)',
            ['ids' => array_map(static fn (StoreId $id) => $id->value, $ids)],
            ['ids' => ArrayParameterType::STRING],
        ));
    }

    public function slugExists(string $slug): bool
    {
        return false !== $this->db->fetchOne('SELECT 1 FROM store_stores WHERE slug = :s', ['s' => $slug]);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): Store
    {
        return Reflector::hydrate(Store::class, [
            'id' => StoreId::fromString((string) $row['uuid']),
            'name' => (string) $row['name'],
            'slug' => (string) $row['slug'],
            'createdBy' => (string) $row['created_by'],
            'createdAt' => Dates::fromDb((string) $row['created_at']),
            'updatedAt' => Dates::fromDb((string) $row['updated_at']),
        ]);
    }
}
