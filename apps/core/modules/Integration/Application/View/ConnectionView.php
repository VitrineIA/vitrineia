<?php

declare(strict_types=1);

namespace Modules\Integration\Application\View;

use Modules\Integration\Domain\StoreConnection;

final readonly class ConnectionView
{
    /** @param array{customers: int, products: int, orders: int} $counts */
    public function __construct(
        public ?StoreConnection $connection,
        public ?int $progress,
        public array $counts,
    ) {
    }
}
