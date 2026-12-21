<?php

declare(strict_types=1);

namespace Tests\Support;

use Modules\Integration\Infrastructure\IntegrationEvent\StoreConnectionInterruptedIntegrationEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

/** Stands in for the modules that will pause campaigns. */
final class InterruptionRecorder
{
    /** @var list<StoreConnectionInterruptedIntegrationEvent> */
    public array $events = [];

    #[AsEventListener]
    public function onInterrupted(StoreConnectionInterruptedIntegrationEvent $event): void
    {
        $this->events[] = $event;
    }
}
