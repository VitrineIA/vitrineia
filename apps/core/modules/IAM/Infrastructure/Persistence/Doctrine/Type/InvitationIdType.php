<?php

declare(strict_types=1);

namespace Modules\IAM\Infrastructure\Persistence\Doctrine\Type;

use Modules\IAM\Domain\ValueObject\InvitationId;
use Modules\Shared\Infrastructure\Persistence\Doctrine\Type\IdentityType;

/** @extends IdentityType<InvitationId> */
final class InvitationIdType extends IdentityType
{
    public const string NAME = 'invitation_id';

    protected function identityClass(): string
    {
        return InvitationId::class;
    }
}
