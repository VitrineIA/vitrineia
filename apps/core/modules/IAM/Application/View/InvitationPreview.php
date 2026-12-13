<?php

declare(strict_types=1);

namespace Modules\IAM\Application\View;

final readonly class InvitationPreview
{
    public function __construct(
        public string $storeName,
        public string $email,
        public string $role,
        public string $status,
        public \DateTimeImmutable $expiresAt,
        public bool $accountExists,
    ) {
    }
}
