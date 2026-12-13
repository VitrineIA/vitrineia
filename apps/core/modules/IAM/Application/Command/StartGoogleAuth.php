<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Command;

final readonly class StartGoogleAuth
{
    public function __construct(
        public string $intent,
        public ?string $userId = null,
        public ?string $invitationToken = null,
        public ?string $redirectTo = null,
    ) {
    }
}
