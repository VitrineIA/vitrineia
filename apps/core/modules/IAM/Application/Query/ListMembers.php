<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Query;

final readonly class ListMembers
{
    public function __construct(
        public string $storeId,
    ) {
    }
}
