<?php

declare(strict_types=1);

namespace Modules\IAM\Domain\Event;

use Modules\IAM\Domain\ValueObject\Role;
use Modules\IAM\Domain\ValueObject\UserId;
use Modules\Shared\Domain\DomainEvent;
use Modules\Shared\Domain\StoreId;

final class MemberJoined extends DomainEvent
{
    public function __construct(
        public readonly StoreId $storeId,
        public readonly UserId $userId,
        public readonly Role $role,
        public readonly bool $founder,
    ) {
        parent::__construct();
    }
}
