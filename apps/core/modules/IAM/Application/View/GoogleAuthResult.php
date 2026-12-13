<?php

declare(strict_types=1);

namespace Modules\IAM\Application\View;

use Modules\IAM\Application\Port\IssuedSession;

final readonly class GoogleAuthResult
{
    private function __construct(
        public string $intent,
        public bool $success,
        public ?string $reason,
        public ?IssuedSession $session,
        public ?string $redirectTo,
    ) {
    }

    public static function success(string $intent, ?IssuedSession $session, ?string $redirectTo): self
    {
        return new self($intent, true, null, $session, $redirectTo);
    }

    public static function failure(string $intent, string $reason, ?string $redirectTo = null): self
    {
        return new self($intent, false, $reason, null, $redirectTo);
    }
}
