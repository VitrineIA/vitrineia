<?php

declare(strict_types=1);

namespace Modules\Integration\Domain\Event;

use Modules\Shared\Domain\DomainEvent;
use Modules\Shared\Domain\StoreId;

/**
 * The store stopped receiving data from the platform. Anything acting on its behalf must pause.
 */
final class StoreConnectionInterrupted extends DomainEvent
{
    public function __construct(
        public readonly StoreId $storeId,
        public readonly string $reason,
    ) {
        parent::__construct();
    }
}
