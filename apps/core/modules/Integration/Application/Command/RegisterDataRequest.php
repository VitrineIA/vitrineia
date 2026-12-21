<?php

declare(strict_types=1);

namespace Modules\Integration\Application\Command;

/** Privacy request (customers/data_request). */
final readonly class RegisterDataRequest
{
    public function __construct(
        public string $externalStoreId,
        public string $externalRequestId,
        public string $customerId,
    ) {
    }
}
