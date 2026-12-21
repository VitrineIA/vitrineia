<?php

declare(strict_types=1);

namespace Modules\Integration\Infrastructure\IntegrationEvent;

/**
 * Public event: the store no longer receives data from the e-commerce platform. Whoever acts on its behalf must pause.
 */
final readonly class StoreConnectionInterruptedIntegrationEvent
{
    /** @param string $reason merchant, uninstalled, access_revoked or payment_required */
    public function __construct(
        public string $storeId,
        public string $reason,
    ) {
    }
}
