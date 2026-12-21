<?php

declare(strict_types=1);

namespace Modules\Integration\Application\Query;

final readonly class ExportCustomerData
{
    public function __construct(
        public string $storeId,
        public string $requestId,
    ) {
    }
}
