<?php

declare(strict_types=1);

namespace Modules\Integration\Domain;

use Modules\Integration\Domain\Event\StoreConnectionInterrupted;
use Modules\Integration\Domain\Exception\IntegrationException;
use Modules\Integration\Domain\ValueObject\ConnectionId;
use Modules\Integration\Domain\ValueObject\ConnectionStatus;
use Modules\Integration\Domain\ValueObject\DisconnectReason;
use Modules\Integration\Domain\ValueObject\ExternalStore;
use Modules\Integration\Domain\ValueObject\FailureReason;
use Modules\Shared\Domain\AggregateRoot;
use Modules\Shared\Domain\Identity;
use Modules\Shared\Domain\StoreId;

/**
 * Connection between a VitrineIA store and its store on the e-commerce platform. One per store.
 *
 * Objects are `private(set)`, not `readonly`: locking the row makes the ORM set them again.
 */
final class StoreConnection extends AggregateRoot
{
    public const string NUVEMSHOP = 'nuvemshop';

    private function __construct(
        public private(set) ConnectionId $id,
        public private(set) StoreId $storeId,
        public readonly string $platform,
        public readonly string $externalStoreId,
        public private(set) string $externalStoreName,
        public private(set) ?string $externalStoreUrl,
        public private(set) \DateTimeImmutable $externalCreatedAt,
        /** Encrypted. Null as soon as the store disconnects. */
        public private(set) ?string $encryptedToken,
        public private(set) ConnectionStatus $status,
        public private(set) ?FailureReason $failureReason,
        public private(set) ?DisconnectReason $disconnectReason,
        public private(set) string $connectedBy,
        public private(set) \DateTimeImmutable $connectedAt,
        public private(set) ?\DateTimeImmutable $lastSynchronizedAt,
        public private(set) ?\DateTimeImmutable $disconnectedAt,
        public private(set) \DateTimeImmutable $updatedAt,
    ) {
    }

    public static function connect(
        ConnectionId $id,
        StoreId $storeId,
        ExternalStore $externalStore,
        string $encryptedToken,
        string $connectedBy,
        \DateTimeImmutable $now,
    ): self {
        return new self(
            $id,
            $storeId,
            self::NUVEMSHOP,
            $externalStore->id,
            $externalStore->name,
            $externalStore->url,
            $externalStore->createdAt,
            $encryptedToken,
            ConnectionStatus::Connected,
            null,
            null,
            $connectedBy,
            $now,
            null,
            null,
            $now,
        );
    }

    public function id(): Identity
    {
        return $this->id;
    }

    /** Same store, new token: after a disconnection, a revoked access or simply a new authorization. */
    public function reconnect(ExternalStore $externalStore, string $encryptedToken, string $connectedBy, \DateTimeImmutable $now): void
    {
        if ($externalStore->id !== $this->externalStoreId) {
            throw IntegrationException::differentExternalStore();
        }
        $this->externalStoreName = $externalStore->name;
        $this->externalStoreUrl = $externalStore->url;
        $this->encryptedToken = $encryptedToken;
        $this->status = ConnectionStatus::Connected;
        $this->failureReason = null;
        $this->disconnectReason = null;
        $this->disconnectedAt = null;
        $this->connectedBy = $connectedBy;
        $this->connectedAt = $now;
        $this->updatedAt = $now;
    }

    public function isActive(): bool
    {
        return ConnectionStatus::Disconnected !== $this->status && null !== $this->encryptedToken;
    }

    /** The routine reconciliation of a synchronized store does not change what the merchant sees. */
    public function startImporting(\DateTimeImmutable $now): void
    {
        $this->assertActive();
        if (ConnectionStatus::Synchronized === $this->status) {
            return;
        }
        $this->status = ConnectionStatus::Importing;
        $this->failureReason = null;
        $this->updatedAt = $now;
    }

    /** @param \DateTimeImmutable $synchronizedUntil start of the run: later changes belong to the next one */
    public function markSynchronized(\DateTimeImmutable $synchronizedUntil, \DateTimeImmutable $now): void
    {
        $this->assertActive();
        $this->status = ConnectionStatus::Synchronized;
        $this->failureReason = null;
        $this->lastSynchronizedAt = $synchronizedUntil;
        $this->updatedAt = $now;
    }

    public function fail(FailureReason $reason, \DateTimeImmutable $now): void
    {
        if (!$this->isActive() || (ConnectionStatus::Failed === $this->status && $reason === $this->failureReason)) {
            return;
        }
        $this->status = ConnectionStatus::Failed;
        $this->failureReason = $reason;
        $this->updatedAt = $now;
        if (FailureReason::ProviderUnavailable !== $reason) {
            $this->recordEvent(new StoreConnectionInterrupted($this->storeId, $reason->value));
        }
    }

    public function disconnect(DisconnectReason $reason, \DateTimeImmutable $now): void
    {
        if (ConnectionStatus::Disconnected === $this->status) {
            return;
        }
        $this->encryptedToken = null;
        $this->status = ConnectionStatus::Disconnected;
        $this->failureReason = null;
        $this->disconnectReason = $reason;
        $this->disconnectedAt = $now;
        $this->updatedAt = $now;
        $this->recordEvent(new StoreConnectionInterrupted($this->storeId, $reason->value));
    }

    private function assertActive(): void
    {
        if (!$this->isActive()) {
            throw IntegrationException::notConnected();
        }
    }
}
