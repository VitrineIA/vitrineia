<?php

declare(strict_types=1);

namespace Modules\Integration\Application\Port;

final readonly class ProductSnapshot
{
    public function __construct(
        public string $externalId,
        public string $name,
        public \DateTimeImmutable $createdAt,
        public \DateTimeImmutable $updatedAt,
    ) {
    }
}
