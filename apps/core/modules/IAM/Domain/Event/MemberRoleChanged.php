<?php

declare(strict_types=1);

namespace Modules\IAM\Domain\Event;

use Modules\IAM\Domain\ValueObject\Role;
use Modules\IAM\Domain\ValueObject\UserId;
use Modules\Shared\Domain\DomainEvent;
use Modules\Shared\Domain\StoreId;

final class MemberRoleChanged extends DomainEvent
{
    public function __construct(
        public readonly StoreId $storeId,
        public readonly UserId $actorId,
        public readonly UserId $userId,
        public readonly Role $from,
        public readonly Role $to,
    ) {
        parent::__construct();
    }
}
