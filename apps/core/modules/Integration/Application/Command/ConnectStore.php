<?php

declare(strict_types=1);

namespace Modules\Integration\Application\Command;

final readonly class ConnectStore
{
    public function __construct(
        public string $storeId,
        public string $userId,
        #[\SensitiveParameter] public string $code,
        #[\SensitiveParameter] public string $state,
    ) {
    }
}
