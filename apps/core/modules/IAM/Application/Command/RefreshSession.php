<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Command;

final readonly class RefreshSession
{
    public function __construct(
        public string $refreshToken,
    ) {
    }
}
