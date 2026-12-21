<?php

declare(strict_types=1);

namespace Modules\Integration\Application\Command;

use Modules\Integration\Application\Port\CommerceMirror;
use Modules\Integration\Domain\Repository\StoreConnectionRepository;
use Modules\Shared\Application\CommandHandler;
use Modules\Shared\Application\TransactionManager;

final readonly class EraseCustomerHandler implements CommandHandler
{
    public function __construct(
        private StoreConnectionRepository $connections,
        private CommerceMirror $mirror,
        private TransactionManager $transaction,
    ) {
    }

    /** Also applies to disconnected stores: the data is still here. */
    public function handle(EraseCustomer $command): void
    {
        $this->transaction->run(function () use ($command): void {
            foreach ($this->connections->findByExternalStore($command->externalStoreId) as $found) {
                if (null !== $this->connections->lock($found->id)) {
                    $this->mirror->eraseCustomer($found->storeId, $command->customerId, $command->orderIds);
                }
            }
        });
    }
}
