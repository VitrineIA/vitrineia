<?php

declare(strict_types=1);

namespace Modules\Store\Domain\Event;

use Modules\Shared\Domain\DomainEvent;
use Modules\Shared\Domain\StoreId;

final class StoreCreated extends DomainEvent
{
    public function __construct(
        public readonly StoreId $storeId,
        public readonly string $name,
        public readonly string $createdBy,
    ) {
        parent::__construct();
    }
}
