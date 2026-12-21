<?php

declare(strict_types=1);

namespace Modules\Integration\Application\Port;

/** Result of the OAuth exchange. */
final readonly class AccessGrant
{
    /** @param list<string> $scopes */
    public function __construct(
        #[\SensitiveParameter] public string $token,
        public string $externalStoreId,
        public array $scopes,
    ) {
    }
}
