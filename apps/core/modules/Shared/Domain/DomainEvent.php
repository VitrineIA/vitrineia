<?php

declare(strict_types=1);

namespace Modules\Shared\Domain;

abstract class DomainEvent
{
    public readonly \DateTimeImmutable $occurredOn;

    public function __construct(?\DateTimeImmutable $occurredOn = null)
    {
        $this->occurredOn = $occurredOn ?? new \DateTimeImmutable();
    }
}
