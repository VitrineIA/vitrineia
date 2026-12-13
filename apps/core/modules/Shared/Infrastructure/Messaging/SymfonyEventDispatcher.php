<?php

declare(strict_types=1);

namespace Modules\Shared\Infrastructure\Messaging;

use Modules\Shared\Application\EventDispatcher;
use Psr\EventDispatcher\EventDispatcherInterface;

/**
 * Despacha eventos de domínio e de integração de forma síncrona, dentro da transação do caso de uso.
 * Efeitos externos (e-mail) são enfileirados no Messenger (transporte Doctrine), então só saem após o commit.
 */
final readonly class SymfonyEventDispatcher implements EventDispatcher
{
    public function __construct(private EventDispatcherInterface $dispatcher)
    {
    }

    public function dispatch(object $event): void
    {
        $this->dispatcher->dispatch($event);
    }
}
