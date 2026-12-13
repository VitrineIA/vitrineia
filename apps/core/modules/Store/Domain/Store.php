<?php

declare(strict_types=1);

namespace Modules\Store\Domain;

use Modules\Shared\Domain\AggregateRoot;
use Modules\Shared\Domain\Identity;
use Modules\Shared\Domain\StoreId;
use Modules\Store\Domain\Event\StoreCreated;
use Modules\Store\Domain\Exception\StoreException;

/**
 * A loja do lojista: o tenant da VitrineIA. Integrações (Nuvemshop) e configurações entram aqui depois.
 */
final class Store extends AggregateRoot
{
    private function __construct(
        public readonly StoreId $id,
        public private(set) string $name,
        public readonly string $slug,
        public readonly string $createdBy,
        public readonly \DateTimeImmutable $createdAt,
        public private(set) \DateTimeImmutable $updatedAt,
    ) {
    }

    public static function create(StoreId $id, string $name, string $slug, string $createdBy, \DateTimeImmutable $now): self
    {
        $store = new self($id, self::normalizeName($name), $slug, $createdBy, $now, $now);
        $store->recordEvent(new StoreCreated($id, $store->name, $createdBy));

        return $store;
    }

    public function id(): Identity
    {
        return $this->id;
    }

    public function rename(string $name, \DateTimeImmutable $now): void
    {
        $this->name = self::normalizeName($name);
        $this->updatedAt = $now;
    }

    public static function slugify(string $name): string
    {
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name);
        $slug = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', false === $ascii ? $name : $ascii), '-'));

        return '' === $slug ? 'loja' : substr($slug, 0, 60);
    }

    private static function normalizeName(string $name): string
    {
        $name = trim((string) preg_replace('/\s+/u', ' ', $name));
        if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
            throw StoreException::invalidName();
        }

        return $name;
    }
}
