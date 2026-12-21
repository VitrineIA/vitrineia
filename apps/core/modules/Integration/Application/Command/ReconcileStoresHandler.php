<?php

declare(strict_types=1);

namespace Modules\Integration\Application\Command;

use Modules\Integration\Application\Port\IntegrationQueue;
use Modules\Integration\Domain\Repository\StoreConnectionRepository;
use Modules\Shared\Application\CommandHandler;
use Modules\Shared\Application\TransactionManager;

final readonly class ReconcileStoresHandler implements CommandHandler
{
    public function __construct(
        private StoreConnectionRepository $connections,
        private IntegrationQueue $queue,
        private TransactionManager $transaction,
    ) {
    }

    public function handle(ReconcileStores $command): void
    {
        $this->transaction->run(function (): void {
            foreach ($this->connections->storesToReconcile() as $storeId) {
                $this->queue->synchronize($storeId);
            }
        });
    }
}
