<?php

declare(strict_types=1);

namespace Tests\Unit\Integration\Domain;

use Modules\Integration\Domain\Event\StoreConnectionInterrupted;
use Modules\Integration\Domain\Exception\IntegrationException;
use Modules\Integration\Domain\StoreConnection;
use Modules\Integration\Domain\ValueObject\ConnectionId;
use Modules\Integration\Domain\ValueObject\ConnectionStatus;
use Modules\Integration\Domain\ValueObject\DisconnectReason;
use Modules\Integration\Domain\ValueObject\ExternalStore;
use Modules\Integration\Domain\ValueObject\FailureReason;
use Modules\Shared\Domain\StoreId;
use PHPUnit\Framework\TestCase;

final class StoreConnectionTest extends TestCase
{
    private \DateTimeImmutable $now;
    private StoreConnection $connection;

    protected function setUp(): void
    {
        $this->now = new \DateTimeImmutable('2026-12-21 12:00 UTC');
        $this->connection = StoreConnection::connect(ConnectionId::generate(), StoreId::generate(), $this->externalStore('789'), 'encrypted', 'user', $this->now);
    }

    private function externalStore(string $id): ExternalStore
    {
        return new ExternalStore($id, 'Loja', null, $this->now);
    }

    public function test_routine_reconciliation_keeps_the_store_synchronized(): void
    {
        $this->connection->startImporting($this->now);
        self::assertSame(ConnectionStatus::Importing, $this->connection->status);
        $this->connection->markSynchronized($this->now, $this->now);

        $this->connection->startImporting($this->now);
        self::assertSame(ConnectionStatus::Synchronized, $this->connection->status);
    }

    public function test_disconnecting_discards_the_token_and_warns_once(): void
    {
        $this->connection->disconnect(DisconnectReason::Merchant, $this->now);
        $this->connection->disconnect(DisconnectReason::Uninstalled, $this->now);

        self::assertNull($this->connection->encryptedToken);
        self::assertSame(DisconnectReason::Merchant, $this->connection->disconnectReason);
        self::assertCount(1, $this->connection->pullDomainEvents());
    }

    public function test_only_a_refusal_interrupts_other_modules(): void
    {
        $this->connection->fail(FailureReason::ProviderUnavailable, $this->now);
        self::assertSame([], $this->connection->pullDomainEvents());

        $this->connection->fail(FailureReason::AccessRevoked, $this->now);
        $this->connection->fail(FailureReason::AccessRevoked, $this->now);
        $events = $this->connection->pullDomainEvents();
        self::assertCount(1, $events);
        self::assertInstanceOf(StoreConnectionInterrupted::class, $events[0]);
        self::assertSame('access_revoked', $events[0]->reason);
    }

    public function test_disconnected_store_does_not_synchronize(): void
    {
        $this->connection->disconnect(DisconnectReason::Merchant, $this->now);

        $this->expectException(IntegrationException::class);
        $this->connection->markSynchronized($this->now, $this->now);
    }

    public function test_reconnects_only_to_the_same_store(): void
    {
        $this->connection->disconnect(DisconnectReason::Merchant, $this->now);
        $this->connection->reconnect($this->externalStore('789'), 'new', 'user', $this->now);
        self::assertTrue($this->connection->isActive());
        self::assertNull($this->connection->disconnectReason);

        $this->expectException(IntegrationException::class);
        $this->connection->reconnect($this->externalStore('555'), 'new', 'user', $this->now);
    }
}
