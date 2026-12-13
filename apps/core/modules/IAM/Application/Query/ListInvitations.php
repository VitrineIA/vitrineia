<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Query;

final readonly class ListInvitations
{
    public function __construct(
        public string $storeId,
    ) {
    }
}
