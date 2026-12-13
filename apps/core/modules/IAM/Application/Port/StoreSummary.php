<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Port;

final readonly class StoreSummary
{
    public function __construct(
        public string $id,
        public string $name,
        public string $slug,
    ) {
    }
}
