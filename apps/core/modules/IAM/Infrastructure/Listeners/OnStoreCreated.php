<?php

declare(strict_types=1);

namespace Modules\IAM\Infrastructure\Listeners;

use Modules\IAM\Application\Command\FoundTeam;
use Modules\Shared\Application\CommandBus;
use Modules\Store\Infrastructure\IntegrationEvent\StoreCreatedIntegrationEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

/**
 * Quem cria a loja vira o primeiro Owner. Roda na mesma transação da criação da loja.
 */
#[AsEventListener]
final readonly class OnStoreCreated
{
    public function __construct(private CommandBus $commands)
    {
    }

    public function __invoke(StoreCreatedIntegrationEvent $event): void
    {
        $this->commands->dispatch(new FoundTeam($event->storeId, $event->createdBy));
    }
}
