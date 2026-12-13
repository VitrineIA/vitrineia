<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Command;

use Modules\IAM\Domain\Exception\IamException;
use Modules\IAM\Domain\Repository\TeamRepository;
use Modules\IAM\Domain\ValueObject\UserId;
use Modules\Shared\Application\CommandHandler;
use Modules\Shared\Application\EventDispatcher;
use Modules\Shared\Application\EventDispatchingHandler;
use Modules\Shared\Application\TransactionManager;
use Modules\Shared\Domain\StoreId;

final class RemoveMemberHandler extends EventDispatchingHandler implements CommandHandler
{
    public function __construct(
        private readonly TeamRepository $teams,
        private readonly TransactionManager $transaction,
        EventDispatcher $dispatcher,
    ) {
        parent::__construct($dispatcher);
    }

    public function handle(RemoveMember $command): void
    {
        $this->transaction->run(function () use ($command): void {
            $team = $this->teams->findByStore(StoreId::fromString($command->storeId)) ?? throw IamException::notAMember();
            $team->removeMember(UserId::fromString($command->actorId), UserId::fromString($command->targetId));
            $this->teams->save($team);
            $this->dispatchEvents($team);
        });
    }
}
