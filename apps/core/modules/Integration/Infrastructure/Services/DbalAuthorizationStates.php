<?php

declare(strict_types=1);

namespace Modules\Integration\Infrastructure\Services;

use Doctrine\DBAL\Connection;
use Modules\Integration\Application\Port\AuthorizationStates;
use Modules\Shared\Domain\Clock;
use Modules\Shared\Domain\StoreId;
use Modules\Shared\Infrastructure\Persistence\Dates;

final readonly class DbalAuthorizationStates implements AuthorizationStates
{
    private const string LIFETIME = '+10 minutes';

    public function __construct(private Connection $connection, private Clock $clock)
    {
    }

    /** The store id goes in the clear at the start, so that the dashboard knows which store to finish connecting. */
    public function start(StoreId $storeId, string $userId): string
    {
        $now = $this->clock->now();
        $state = $storeId->value.'.'.bin2hex(random_bytes(32));
        $this->connection->executeStatement('DELETE FROM integration_authorization_states WHERE expires_at < :now', ['now' => Dates::toDatabase($now)]);
        $this->connection->insert('integration_authorization_states', [
            'state_hash' => hash('sha256', $state),
            'store_uuid' => $storeId->value,
            'user_uuid' => $userId,
            'expires_at' => Dates::toDatabase($now->modify(self::LIFETIME)),
        ]);

        return $state;
    }

    public function consume(StoreId $storeId, string $userId, string $state): bool
    {
        return 1 === $this->connection->executeStatement(
            'DELETE FROM integration_authorization_states
             WHERE state_hash = :hash AND store_uuid = :store AND user_uuid = :user AND expires_at > :now',
            ['hash' => hash('sha256', $state), 'store' => $storeId->value, 'user' => $userId, 'now' => Dates::toDatabase($this->clock->now())],
        );
    }
}
