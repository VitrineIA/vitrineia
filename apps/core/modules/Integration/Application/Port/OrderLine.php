<?php

declare(strict_types=1);

namespace Modules\Integration\Application\Port;

final readonly class OrderLine
{
    public function __construct(
        public string $productId,
        public string $name,
        public int $quantity,
        public string $price,
    ) {
    }
}
