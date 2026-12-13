<?php

declare(strict_types=1);

namespace Tests\Unit\Store\Domain;

use Modules\Shared\Domain\StoreId;
use Modules\Store\Domain\Event\StoreCreated;
use Modules\Store\Domain\Exception\StoreException;
use Modules\Store\Domain\Store;
use PHPUnit\Framework\TestCase;

final class StoreTest extends TestCase
{
    public function test_slugify(): void
    {
        self::assertSame('cafe-sao-joao', Store::slugify('Café São João!'));
        self::assertSame('loja', Store::slugify('***'));
    }

    public function test_create_records_event(): void
    {
        $store = Store::create(StoreId::generate(), '  Minha   Loja ', 'minha-loja', 'u', new \DateTimeImmutable());

        self::assertSame('Minha Loja', $store->name);
        self::assertInstanceOf(StoreCreated::class, $store->pullDomainEvents()[0]);
    }

    public function test_rejects_short_name(): void
    {
        $this->expectException(StoreException::class);
        Store::create(StoreId::generate(), 'A', 'a', 'u', new \DateTimeImmutable());
    }
}
