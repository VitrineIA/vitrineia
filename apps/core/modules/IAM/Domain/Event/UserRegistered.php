<?php

declare(strict_types=1);

namespace Modules\IAM\Domain\Event;

use Modules\IAM\Domain\ValueObject\UserId;
use Modules\Shared\Domain\DomainEvent;

final class UserRegistered extends DomainEvent
{
    public function __construct(
        public readonly UserId $userId,
        public readonly string $email,
        public readonly string $name,
        public readonly ?string $provider,
        public readonly bool $emailVerified,
    ) {
        parent::__construct();
    }
}
