<?php

declare(strict_types=1);

namespace Modules\Integration\Application\Command;

use Modules\Integration\Application\Port\CommerceMirror;
use Modules\Integration\Application\Port\EcommercePlatform;
use Modules\Integration\Application\Port\IntegrationQueue;
use Modules\Integration\Application\Port\PlatformAccess;
use Modules\Integration\Application\Port\PlatformFailure;
use Modules\Integration\Application\Port\PlatformFailureKind;
use Modules\Integration\Application\Port\TokenCipher;
use Modules\Integration\Domain\Repository\StoreConnectionRepository;
use Modules\Integration\Domain\StoreConnection;
use Modules\Integration\Domain\ValueObject\DisconnectReason;
use Modules\Integration\Domain\ValueObject\FailureReason;
use Modules\Shared\Application\CommandHandler;
use Modules\Shared\Application\EventDispatcher;
use Modules\Shared\Application\EventDispatchingHandler;
use Modules\Shared\Application\TransactionManager;
use Modules\Shared\Domain\Clock;

final class ProcessNotificationHandler extends EventDispatchingHandler implements CommandHandler
{
    public function __construct(
        private readonly StoreConnectionRepository $connections,
        private readonly EcommercePlatform $platform,
        private readonly CommerceMirror $mirror,
        private readonly TokenCipher $cipher,
        private readonly IntegrationQueue $queue,
        private readonly TransactionManager $transaction,
        private readonly Clock $clock,
        EventDispatcher $dispatcher,
    ) {
        parent::__construct($dispatcher);
    }

    /** @throws PlatformFailure when the platform cannot answer now and the notice should be tried again */
    public function handle(ProcessNotification $command): void
    {
        foreach ($this->connections->findByExternalStore($command->externalStoreId) as $connection) {
            if ($connection->isActive()) {
                $this->process($connection, $command);
            }
        }
    }

    private function process(StoreConnection $connection, ProcessNotification $command): void
    {
        [$resource] = explode('/', $command->event);
        $connectedAt = $connection->connectedAt;
        try {
            $token = $this->cipher->decrypt($connection->storeId, (string) $connection->encryptedToken)
                ?? throw new PlatformFailure(PlatformFailureKind::AccessRefused, 'The stored token cannot be decrypted.');
            $access = new PlatformAccess($connection->externalStoreId, $token);
            $resourceId = $command->resourceId;
            $apply = match (true) {
                'customer' === $resource && null !== $resourceId => $this->customer($access, $resourceId),
                'order' === $resource && null !== $resourceId => $this->order($access, $resourceId),
                'app' === $resource => $this->application($access, $command->event),
                default => null,
            };
        } catch (PlatformFailure $exception) {
            $apply = $this->refusal($exception, $command->event) ?? throw $exception;
        }
        if (null === $apply) {
            return;
        }

        $this->transaction->run(function () use ($connection, $connectedAt, $apply): void {
            $connection = $this->connections->lock($connection->id);
            // Reconnected while we asked: the answer was about the previous authorization.
            if (null === $connection || !$connection->isActive() || $connection->connectedAt != $connectedAt) {
                return;
            }
            $apply($connection);
            $this->connections->save($connection);
            $this->dispatchEvents($connection);
        });
    }

    /** @return \Closure(StoreConnection): void */
    private function customer(PlatformAccess $access, string $customerId): \Closure
    {
        $customer = $this->platform->fetchCustomer($access, $customerId);

        return null === $customer
            ? fn (StoreConnection $connection) => $this->mirror->eraseCustomer($connection->storeId, $customerId)
            : fn (StoreConnection $connection) => $this->mirror->save($connection->storeId, [$customer]);
    }

    /** @return (\Closure(StoreConnection): void)|null */
    private function order(PlatformAccess $access, string $orderId): ?\Closure
    {
        $order = $this->platform->fetchOrder($access, $orderId);

        return null === $order ? null : fn (StoreConnection $connection) => $this->mirror->save($connection->storeId, [$order]);
    }

    /**
     * Uninstalled, suspended or resumed. A late retry may describe the past, so the API has the last word:
     * if it still answers, the app is installed.
     *
     * @return (\Closure(StoreConnection): void)|null
     */
    private function application(PlatformAccess $access, string $event): ?\Closure
    {
        $this->platform->fetchStore($access);

        return 'app/resumed' === $event ? fn (StoreConnection $connection) => $this->queue->synchronize($connection->storeId) : null;
    }

    /** @return (\Closure(StoreConnection): void)|null */
    private function refusal(PlatformFailure $failure, string $event): ?\Closure
    {
        return match ($failure->kind) {
            PlatformFailureKind::AccessRefused => 'app/uninstalled' === $event
                ? fn (StoreConnection $connection) => $connection->disconnect(DisconnectReason::Uninstalled, $this->clock->now())
                : fn (StoreConnection $connection) => $connection->fail(FailureReason::AccessRevoked, $this->clock->now()),
            PlatformFailureKind::PaymentRequired => fn (StoreConnection $connection) => $connection->fail(FailureReason::PaymentRequired, $this->clock->now()),
            default => null,
        };
    }
}
