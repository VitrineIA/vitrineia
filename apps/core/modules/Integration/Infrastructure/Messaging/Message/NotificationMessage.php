<?php

declare(strict_types=1);

namespace Modules\Integration\Infrastructure\Messaging\Message;

final readonly class NotificationMessage implements IntegrationMessage
{
    public function __construct(
        public string $event,
        public string $externalStoreId,
        public ?string $resourceId,
    ) {
    }
}
