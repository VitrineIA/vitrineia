<?php

declare(strict_types=1);

namespace Modules\Integration\Infrastructure\Messaging\Message;

final readonly class CustomerErasureMessage implements IntegrationMessage
{
    /** @param list<string> $orderIds */
    public function __construct(
        public string $externalStoreId,
        public string $customerId,
        public array $orderIds,
    ) {
    }
}
