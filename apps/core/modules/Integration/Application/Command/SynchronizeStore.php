<?php

declare(strict_types=1);

namespace Modules\Integration\Application\Command;

final readonly class SynchronizeStore
{
    public function __construct(
        public string $storeId,
    ) {
    }
}
