<?php

declare(strict_types=1);

namespace Modules\Integration\Application\Port;

final readonly class OrderSnapshot
{
    /** @param list<OrderLine> $lines */
    public function __construct(
        public string $externalId,
        public ?string $customerId,
        public string $number,
        public string $status,
        public string $paymentStatus,
        public string $total,
        public string $currency,
        public ?\DateTimeImmutable $paidAt,
        public ?\DateTimeImmutable $cancelledAt,
        public \DateTimeImmutable $createdAt,
        public \DateTimeImmutable $updatedAt,
        public array $lines,
    ) {
    }
}
