<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Query;

final readonly class ListAuditEvents
{
    public function __construct(
        public string $storeId,
        public int $page = 1,
        public int $perPage = 20,
    ) {
    }
}
