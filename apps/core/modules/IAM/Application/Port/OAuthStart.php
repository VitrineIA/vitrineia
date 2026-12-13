<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Port;

final readonly class OAuthStart
{
    public function __construct(
        public string $state,
        public string $nonce,
        public string $codeChallenge,
    ) {
    }
}
