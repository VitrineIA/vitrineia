<?php

declare(strict_types=1);

namespace Modules\Integration\Application\Command;

use Modules\Integration\Application\Port\AccessGrant;
use Modules\Integration\Application\Port\AuthorizationStates;
use Modules\Integration\Application\Port\EcommercePlatform;
use Modules\Integration\Application\Port\PlatformAccess;
use Modules\Integration\Application\Port\PlatformFailure;
use Modules\Integration\Application\Port\TokenCipher;
use Modules\Integration\Application\Support\ImportScheduler;
use Modules\Integration\Domain\Exception\IntegrationException;
use Modules\Integration\Domain\Repository\StoreConnectionRepository;
use Modules\Integration\Domain\StoreConnection;
use Modules\Shared\Application\CommandHandler;
use Modules\Shared\Application\EventDispatcher;
use Modules\Shared\Application\EventDispatchingHandler;
use Modules\Shared\Application\TransactionManager;
use Modules\Shared\Domain\Clock;
use Modules\Shared\Domain\StoreId;

final class ConnectStoreHandler extends EventDispatchingHandler implements CommandHandler
{
    /** A write scope implies the read one. */
    private const array REQUIRED_RESOURCES = ['customers', 'orders', 'products'];

    public function __construct(
        private readonly AuthorizationStates $states,
        private readonly EcommercePlatform $platform,
        private readonly StoreConnectionRepository $connections,
        private readonly TokenCipher $cipher,
        private readonly ImportScheduler $imports,
        private readonly TransactionManager $transaction,
        private readonly Clock $clock,
        EventDispatcher $dispatcher,
    ) {
        parent::__construct($dispatcher);
    }

    public function handle(ConnectStore $command): void
    {
        $storeId = StoreId::fromString($command->storeId);
        if (!$this->states->consume($storeId, $command->userId, $command->state)) {
            throw IntegrationException::invalidState();
        }

        try {
            $grant = $this->platform->exchangeCode($command->code);
            $this->assertScopes($grant);
            $externalStore = $this->platform->fetchStore(new PlatformAccess($grant->externalStoreId, $grant->token));
        } catch (PlatformFailure) {
            throw IntegrationException::authorizationFailed();
        }

        $this->transaction->run(function () use ($command, $storeId, $grant, $externalStore): void {
            foreach ($this->connections->findByExternalStore($externalStore->id) as $other) {
                if ($other->isActive() && !$other->storeId->equals($storeId)) {
                    throw IntegrationException::externalStoreInUse();
                }
            }

            $now = $this->clock->now();
            $encryptedToken = $this->cipher->encrypt($storeId, $grant->token);
            $connection = $this->connections->findByStore($storeId);
            if (null === $connection) {
                $connection = StoreConnection::connect($this->connections->nextIdentity(), $storeId, $externalStore, $encryptedToken, $command->userId, $now);
            } else {
                $connection = $this->connections->lock($connection->id) ?? throw IntegrationException::notConnected();
                $connection->reconnect($externalStore, $encryptedToken, $command->userId, $now);
            }
            $this->connections->save($connection);
            $this->imports->restart($connection);
            $this->dispatchEvents($connection);
        });
    }

    private function assertScopes(AccessGrant $grant): void
    {
        foreach (self::REQUIRED_RESOURCES as $resource) {
            if ([] === array_intersect(["read_{$resource}", "write_{$resource}"], $grant->scopes)) {
                throw IntegrationException::missingScopes();
            }
        }
    }
}
