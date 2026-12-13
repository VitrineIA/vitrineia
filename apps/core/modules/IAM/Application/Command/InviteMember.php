<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Command;

final readonly class InviteMember
{
    public function __construct(
        public string $storeId,
        public string $actorId,
        public string $email,
        public string $role,
    ) {
    }
}
