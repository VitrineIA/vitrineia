<?php

declare(strict_types=1);

namespace Modules\Integration\Infrastructure\Messaging\Message;

final readonly class SynchronizeStoreMessage implements IntegrationMessage
{
    public function __construct(
        public string $storeId,
    ) {
    }
}
