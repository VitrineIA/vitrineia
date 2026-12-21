<?php

declare(strict_types=1);

namespace Modules\Integration\Application\Command;

/** Privacy request (customers/redact). */
final readonly class EraseCustomer
{
    /** @param list<string> $orderIds */
    public function __construct(
        public string $externalStoreId,
        public string $customerId,
        public array $orderIds,
    ) {
    }
}
