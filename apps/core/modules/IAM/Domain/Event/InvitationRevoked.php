<?php

declare(strict_types=1);

namespace Modules\IAM\Domain\Event;

use Modules\IAM\Domain\ValueObject\InvitationId;
use Modules\IAM\Domain\ValueObject\UserId;
use Modules\Shared\Domain\DomainEvent;
use Modules\Shared\Domain\StoreId;

final class InvitationRevoked extends DomainEvent
{
    public function __construct(
        public readonly InvitationId $invitationId,
        public readonly StoreId $storeId,
        public readonly string $email,
        public readonly UserId $revokedBy,
    ) {
        parent::__construct();
    }
}
