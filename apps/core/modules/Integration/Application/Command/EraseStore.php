<?php

declare(strict_types=1);

namespace Modules\Integration\Application\Command;

/** Privacy request (store/redact). */
final readonly class EraseStore
{
    public function __construct(
        public string $externalStoreId,
    ) {
    }
}
