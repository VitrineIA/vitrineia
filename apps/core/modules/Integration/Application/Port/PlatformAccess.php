<?php

declare(strict_types=1);

namespace Modules\Integration\Application\Port;

/** Credentials for calls on behalf of one store. */
final readonly class PlatformAccess
{
    public function __construct(
        public string $externalStoreId,
        #[\SensitiveParameter] public string $token,
    ) {
    }
}
