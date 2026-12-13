<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Command;

final readonly class ChangePassword
{
    public function __construct(
        public string $userId,
        public ?string $currentPassword,
        public string $newPassword,
        public ?string $keepRefreshToken = null,
    ) {
    }
}
