<?php

declare(strict_types=1);

namespace Modules\Integration\Application\Command;

final readonly class StartAuthorization
{
    public function __construct(
        public string $storeId,
        public string $userId,
    ) {
    }
}
