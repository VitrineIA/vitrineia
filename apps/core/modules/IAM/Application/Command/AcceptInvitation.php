<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Command;

final readonly class AcceptInvitation
{
    public function __construct(
        public string $token,
        public string $userId,
    ) {
    }
}
