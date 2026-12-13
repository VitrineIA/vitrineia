<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Command;

final readonly class LeaveStore
{
    public function __construct(
        public string $storeId,
        public string $userId,
    ) {
    }
}
