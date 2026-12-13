<?php

declare(strict_types=1);

namespace Modules\IAM\Infrastructure\Persistence\Doctrine\Type;

use Modules\IAM\Domain\ValueObject\UserId;
use Modules\Shared\Infrastructure\Persistence\Doctrine\Type\IdentityType;

/** @extends IdentityType<UserId> */
final class UserIdType extends IdentityType
{
    public const string NAME = 'user_id';

    protected function identityClass(): string
    {
        return UserId::class;
    }
}
