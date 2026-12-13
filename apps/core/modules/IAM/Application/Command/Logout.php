<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Command;

final readonly class Logout
{
    public function __construct(
        public ?string $refreshToken,
        public ?string $userId = null,
        public bool $allDevices = false,
    ) {
    }
}
