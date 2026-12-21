<?php

declare(strict_types=1);

namespace Modules\Integration\Application\Command;

use Modules\Integration\Application\Support\ImportScheduler;
use Modules\Integration\Domain\Exception\IntegrationException;
use Modules\Integration\Domain\Repository\StoreConnectionRepository;
use Modules\Shared\Application\CommandHandler;
use Modules\Shared\Application\TransactionManager;
use Modules\Shared\Domain\StoreId;

final readonly class SynchronizeStoreHandler implements CommandHandler
{
    public function __construct(
        private StoreConnectionRepository $connections,
        private ImportScheduler $imports,
        private TransactionManager $transaction,
    ) {
    }

    public function handle(SynchronizeStore $command): void
    {
        $this->transaction->run(function () use ($command): void {
            $connection = $this->connections->findByStore(StoreId::fromString($command->storeId));
            $connection = null === $connection ? null : $this->connections->lock($connection->id);
            if (null === $connection || !$connection->isActive()) {
                throw IntegrationException::notConnected();
            }
            $this->imports->ensure($connection);
        });
    }
}
