<?php

declare(strict_types=1);

namespace Modules\Shared\Domain;

abstract class AggregateRoot extends Entity
{
    /** @var list<DomainEvent> */
    private array $domainEvents = [];

    protected function recordEvent(DomainEvent $event): void
    {
        $this->domainEvents[] = $event;
    }

    /** @return list<DomainEvent> */
    public function pullDomainEvents(): array
    {
        $events = $this->domainEvents;
        $this->domainEvents = [];

        return $events;
    }
}
