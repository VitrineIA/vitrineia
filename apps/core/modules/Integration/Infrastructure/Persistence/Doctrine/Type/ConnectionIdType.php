<?php

declare(strict_types=1);

namespace Modules\Integration\Infrastructure\Persistence\Doctrine\Type;

use Modules\Integration\Domain\ValueObject\ConnectionId;
use Modules\Shared\Infrastructure\Persistence\Doctrine\Type\IdentityType;

/** @extends IdentityType<ConnectionId> */
final class ConnectionIdType extends IdentityType
{
    public const string NAME = 'integration_connection_id';

    protected function identityClass(): string
    {
        return ConnectionId::class;
    }
}
