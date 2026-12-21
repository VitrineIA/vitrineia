<?php

declare(strict_types=1);

namespace Modules\Integration\Application\Command;

use Modules\Integration\Application\Port\CommerceMirror;
use Modules\Integration\Domain\Repository\StoreConnectionRepository;
use Modules\Integration\Domain\ValueObject\DisconnectReason;
use Modules\Shared\Application\CommandHandler;
use Modules\Shared\Application\EventDispatcher;
use Modules\Shared\Application\EventDispatchingHandler;
use Modules\Shared\Application\TransactionManager;
use Modules\Shared\Domain\Clock;

final class EraseStoreHandler extends EventDispatchingHandler implements CommandHandler
{
    public function __construct(
        private readonly StoreConnectionRepository $connections,
        private readonly CommerceMirror $mirror,
        private readonly TransactionManager $transaction,
        private readonly Clock $clock,
        EventDispatcher $dispatcher,
    ) {
        parent::__construct($dispatcher);
    }

    public function handle(EraseStore $command): void
    {
        $this->transaction->run(function () use ($command): void {
            foreach ($this->connections->findByExternalStore($command->externalStoreId) as $found) {
                $connection = $this->connections->lock($found->id);
                if (null === $connection) {
                    continue;
                }
                $connection->disconnect(DisconnectReason::Uninstalled, $this->clock->now());
                $this->mirror->eraseStore($connection->storeId);
                $this->connections->remove($connection);
                $this->dispatchEvents($connection);
            }
        });
    }
}
