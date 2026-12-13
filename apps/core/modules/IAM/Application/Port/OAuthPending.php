<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Port;

use Modules\IAM\Domain\ValueObject\UserId;

final readonly class OAuthPending
{
    public function __construct(
        public string $intent,
        public ?UserId $userId,
        public ?string $invitationToken,
        public ?string $redirectTo,
        public string $codeVerifier,
        public string $nonce,
    ) {
    }
}
