<?php

declare(strict_types=1);

namespace Modules\Store\Infrastructure\Listeners;

use Modules\Shared\Application\EventDispatcher;
use Modules\Store\Domain\Event\StoreCreated;
use Modules\Store\Infrastructure\IntegrationEvent\StoreCreatedIntegrationEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

final readonly class PublishStoreIntegrationEvents
{
    public function __construct(private EventDispatcher $dispatcher)
    {
    }

    #[AsEventListener]
    public function onStoreCreated(StoreCreated $event): void
    {
        $this->dispatcher->dispatch(new StoreCreatedIntegrationEvent($event->storeId->value, $event->name, $event->createdBy));
    }
}
