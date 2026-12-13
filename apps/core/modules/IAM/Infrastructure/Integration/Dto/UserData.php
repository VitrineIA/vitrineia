<?php

declare(strict_types=1);

namespace Modules\IAM\Infrastructure\Integration\Dto;

final readonly class UserData
{
    public function __construct(
        public string $id,
        public string $name,
        public string $email,
        public bool $emailVerified,
    ) {
    }
}
