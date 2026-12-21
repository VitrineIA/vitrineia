<?php

declare(strict_types=1);

namespace Modules\Integration\Application\Port;

/** One page of customers, products or orders. */
final readonly class ResourcePage
{
    /**
     * @param list<CustomerSnapshot|ProductSnapshot|OrderSnapshot> $items
     * @param int                                                  $pauseMilliseconds how long to wait before the next call to respect the rate limit
     */
    public function __construct(
        public array $items,
        public bool $hasNextPage,
        public int $pauseMilliseconds = 0,
    ) {
    }
}
