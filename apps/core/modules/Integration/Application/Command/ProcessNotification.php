<?php

declare(strict_types=1);

namespace Modules\Integration\Application\Command;

/** Webhook notice. It only says that something changed; the current state comes from the platform. */
final readonly class ProcessNotification
{
    public function __construct(
        public string $event,
        public string $externalStoreId,
        public ?string $resourceId,
    ) {
    }
}
