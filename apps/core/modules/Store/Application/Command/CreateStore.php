<?php

declare(strict_types=1);

namespace Modules\Store\Application\Command;

final readonly class CreateStore
{
    public function __construct(
        public string $name,
        public string $createdBy,
    ) {
    }
}
