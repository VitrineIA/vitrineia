<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Command;

final readonly class RegisterUser
{
    public function __construct(
        public string $name,
        public string $email,
        public string $password,
        public ?string $invitationToken = null,
    ) {
    }
}
