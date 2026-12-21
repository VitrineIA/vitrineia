<?php

declare(strict_types=1);

namespace Modules\Integration\Application\Port;

final class PlatformFailure extends \RuntimeException
{
    public function __construct(
        public readonly PlatformFailureKind $kind,
        string $message,
        public readonly int $retryAfterMilliseconds = 0,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, previous: $previous);
    }
}
