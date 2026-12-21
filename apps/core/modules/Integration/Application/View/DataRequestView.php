<?php

declare(strict_types=1);

namespace Modules\Integration\Application\View;

final readonly class DataRequestView
{
    public function __construct(
        public string $id,
        public string $customerId,
        public \DateTimeImmutable $requestedAt,
    ) {
    }
}
