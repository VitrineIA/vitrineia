<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Command;

final readonly class ChangeMemberRole
{
    public function __construct(
        public string $storeId,
        public string $actorId,
        public string $targetId,
        public string $role,
    ) {
    }
}
