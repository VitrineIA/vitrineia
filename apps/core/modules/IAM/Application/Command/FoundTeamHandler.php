<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Command;

use Modules\IAM\Domain\Repository\TeamRepository;
use Modules\IAM\Domain\Team;
use Modules\IAM\Domain\ValueObject\UserId;
use Modules\Shared\Application\CommandHandler;
use Modules\Shared\Application\EventDispatcher;
use Modules\Shared\Application\EventDispatchingHandler;
use Modules\Shared\Application\TransactionManager;
use Modules\Shared\Domain\Clock;
use Modules\Shared\Domain\StoreId;

/**
 * Cria a equipe de uma loja recém-criada, com quem a criou como Owner.
 */
final class FoundTeamHandler extends EventDispatchingHandler implements CommandHandler
{
    public function __construct(
        private readonly TeamRepository $teams,
        private readonly TransactionManager $transaction,
        private readonly Clock $clock,
        EventDispatcher $dispatcher,
    ) {
        parent::__construct($dispatcher);
    }

    public function handle(FoundTeam $command): void
    {
        $this->transaction->run(function () use ($command): void {
            $storeId = StoreId::fromString($command->storeId);
            if (null !== $this->teams->findByStore($storeId)) {
                return;
            }
            $team = Team::found($storeId, UserId::fromString($command->ownerId), $this->clock->now());
            $this->teams->save($team);
            $this->dispatchEvents($team);
        });
    }
}
