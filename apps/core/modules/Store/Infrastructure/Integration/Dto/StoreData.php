<?php

declare(strict_types=1);

namespace Modules\Store\Infrastructure\Integration\Dto;

final readonly class StoreData
{
    public function __construct(
        public string $id,
        public string $name,
        public string $slug,
    ) {
    }
}
