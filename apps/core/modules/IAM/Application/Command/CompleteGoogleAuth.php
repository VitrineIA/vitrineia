<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Command;

final readonly class CompleteGoogleAuth
{
    public function __construct(
        public string $state,
        public ?string $code,
        public ?string $error = null,
    ) {
    }
}
