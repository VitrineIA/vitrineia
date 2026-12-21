<?php

declare(strict_types=1);

namespace Modules\Integration\Application\Port;

/** Only what the product uses. Tax id and addresses are left out on purpose (ADR 0014). */
final readonly class CustomerSnapshot
{
    public function __construct(
        public string $externalId,
        public string $name,
        public ?string $email,
        public ?string $phone,
        public \DateTimeImmutable $createdAt,
        public \DateTimeImmutable $updatedAt,
    ) {
    }
}
