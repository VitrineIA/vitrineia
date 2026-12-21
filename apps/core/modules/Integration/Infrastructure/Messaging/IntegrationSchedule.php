<?php

declare(strict_types=1);

namespace Modules\Integration\Infrastructure\Messaging;

use Modules\Integration\Infrastructure\Messaging\Message\ReconcileStoresMessage;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Messenger\MessageBusInterface;

/** The module's hourly routine, called by vitrineia-integration-reconcile.timer. It only queues the work. */
#[AsCommand(name: 'integration:reconcile', description: 'Queues the reconciliation of every connected store')]
final class IntegrationSchedule extends Command
{
    public function __construct(private readonly MessageBusInterface $bus)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->bus->dispatch(new ReconcileStoresMessage());

        return Command::SUCCESS;
    }
}
