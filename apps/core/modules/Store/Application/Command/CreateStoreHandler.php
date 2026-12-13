<?php

declare(strict_types=1);

namespace Modules\Store\Application\Command;

use Modules\Shared\Application\CommandHandler;
use Modules\Shared\Application\EventDispatcher;
use Modules\Shared\Application\EventDispatchingHandler;
use Modules\Shared\Application\TransactionManager;
use Modules\Shared\Domain\Clock;
use Modules\Store\Application\Port\UserDirectory;
use Modules\Store\Application\View\StoreView;
use Modules\Store\Domain\Exception\StoreException;
use Modules\Store\Domain\Repository\StoreRepository;
use Modules\Store\Domain\Store;

final class CreateStoreHandler extends EventDispatchingHandler implements CommandHandler
{
    public function __construct(
        private readonly StoreRepository $stores,
        private readonly UserDirectory $users,
        private readonly TransactionManager $transaction,
        private readonly Clock $clock,
        EventDispatcher $dispatcher,
    ) {
        parent::__construct($dispatcher);
    }

    public function handle(CreateStore $command): StoreView
    {
        if (!$this->users->isEmailVerified($command->createdBy)) {
            throw StoreException::ownerEmailNotVerified();
        }

        return $this->transaction->run(function () use ($command) {
            $slug = $base = Store::slugify($command->name);
            for ($suffix = 2; $this->stores->slugExists($slug); ++$suffix) {
                $slug = $base.'-'.$suffix;
            }

            $store = Store::create($this->stores->nextIdentity(), $command->name, $slug, $command->createdBy, $this->clock->now());
            $this->stores->save($store);
            $this->dispatchEvents($store); // o IAM cria a equipe com o Owner na mesma transação

            return StoreView::from($store);
        });
    }
}
