<?php

declare(strict_types=1);

namespace Modules\Integration\Infrastructure\Listeners;

use Modules\Integration\Domain\Event\StoreConnectionInterrupted;
use Modules\Integration\Infrastructure\IntegrationEvent\StoreConnectionInterruptedIntegrationEvent;
use Modules\Shared\Application\EventDispatcher;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

final readonly class PublishIntegrationEvents
{
    public function __construct(private EventDispatcher $dispatcher)
    {
    }

    #[AsEventListener]
    public function onInterrupted(StoreConnectionInterrupted $event): void
    {
        $this->dispatcher->dispatch(new StoreConnectionInterruptedIntegrationEvent($event->storeId->value, $event->reason));
    }
}
