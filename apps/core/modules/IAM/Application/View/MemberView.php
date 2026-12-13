<?php

declare(strict_types=1);

namespace Modules\IAM\Application\View;

final readonly class MemberView
{
    public function __construct(
        public string $userId,
        public string $name,
        public string $email,
        public string $role,
        public \DateTimeImmutable $joinedAt,
    ) {
    }
}
