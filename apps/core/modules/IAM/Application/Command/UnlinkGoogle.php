<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Command;

final readonly class UnlinkGoogle
{
    public function __construct(
        public string $userId,
    ) {
    }
}
