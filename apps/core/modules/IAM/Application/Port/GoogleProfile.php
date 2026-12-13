<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Port;

final readonly class GoogleProfile
{
    public function __construct(
        public string $subject,
        public string $email,
        public bool $emailVerified,
        public string $name,
    ) {
    }
}
