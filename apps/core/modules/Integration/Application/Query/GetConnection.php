<?php

declare(strict_types=1);

namespace Modules\Integration\Application\Query;

final readonly class GetConnection
{
    public function __construct(
        public string $storeId,
    ) {
    }
}
