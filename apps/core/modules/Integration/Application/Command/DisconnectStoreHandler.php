<?php

declare(strict_types=1);

namespace Modules\Integration\Application\Command;

use Modules\Integration\Domain\Repository\StoreConnectionRepository;
use Modules\Integration\Domain\ValueObject\DisconnectReason;
use Modules\Shared\Application\CommandHandler;
use Modules\Shared\Application\EventDispatcher;
use Modules\Shared\Application\EventDispatchingHandler;
use Modules\Shared\Application\TransactionManager;
use Modules\Shared\Domain\Clock;
use Modules\Shared\Domain\StoreId;

final class DisconnectStoreHandler extends EventDispatchingHandler implements CommandHandler
{
    public function __construct(
        private readonly StoreConnectionRepository $connections,
        private readonly TransactionManager $transaction,
        private readonly Clock $clock,
        EventDispatcher $dispatcher,
    ) {
        parent::__construct($dispatcher);
    }

    public function handle(DisconnectStore $command): void
    {
        $this->transaction->run(function () use ($command): void {
            $connection = $this->connections->findByStore(StoreId::fromString($command->storeId));
            $connection = null === $connection ? null : $this->connections->lock($connection->id);
            if (null === $connection) {
                return;
            }
            $connection->disconnect(DisconnectReason::Merchant, $this->clock->now());
            $this->connections->save($connection);
            $this->dispatchEvents($connection);
        });
    }
}
