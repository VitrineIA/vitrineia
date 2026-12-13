<?php

declare(strict_types=1);

namespace Modules\Shared\Application;

use Modules\Shared\Domain\AggregateRoot;

abstract class EventDispatchingHandler
{
    public function __construct(
        protected readonly EventDispatcher $dispatcher,
    ) {
    }

    protected function dispatchEvents(AggregateRoot ...$aggregates): void
    {
        foreach ($aggregates as $aggregate) {
            foreach ($aggregate->pullDomainEvents() as $event) {
                $this->dispatcher->dispatch($event);
            }
        }
    }
}
