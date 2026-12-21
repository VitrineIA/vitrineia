<?php

declare(strict_types=1);

namespace Modules\Integration\Application\Command;

use Modules\Integration\Application\Port\DataRequests;
use Modules\Integration\Domain\Repository\StoreConnectionRepository;
use Modules\Shared\Application\CommandHandler;
use Modules\Shared\Application\TransactionManager;

final readonly class RegisterDataRequestHandler implements CommandHandler
{
    public function __construct(
        private StoreConnectionRepository $connections,
        private DataRequests $dataRequests,
        private TransactionManager $transaction,
    ) {
    }

    public function handle(RegisterDataRequest $command): void
    {
        $this->transaction->run(function () use ($command): void {
            foreach ($this->connections->findByExternalStore($command->externalStoreId) as $connection) {
                $this->dataRequests->register($connection->storeId, $command->externalRequestId, $command->customerId);
            }
        });
    }
}
