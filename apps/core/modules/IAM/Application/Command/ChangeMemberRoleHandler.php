<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Command;

use Modules\IAM\Application\View\MemberView;
use Modules\IAM\Domain\Exception\IamException;
use Modules\IAM\Domain\Repository\TeamRepository;
use Modules\IAM\Domain\Repository\UserRepository;
use Modules\IAM\Domain\ValueObject\Role;
use Modules\IAM\Domain\ValueObject\UserId;
use Modules\Shared\Application\CommandHandler;
use Modules\Shared\Application\EventDispatcher;
use Modules\Shared\Application\EventDispatchingHandler;
use Modules\Shared\Application\TransactionManager;
use Modules\Shared\Domain\StoreId;

final class ChangeMemberRoleHandler extends EventDispatchingHandler implements CommandHandler
{
    public function __construct(
        private readonly TeamRepository $teams,
        private readonly UserRepository $users,
        private readonly TransactionManager $transaction,
        EventDispatcher $dispatcher,
    ) {
        parent::__construct($dispatcher);
    }

    public function handle(ChangeMemberRole $command): MemberView
    {
        return $this->transaction->run(function () use ($command) {
            $team = $this->teams->findByStore(StoreId::fromString($command->storeId)) ?? throw IamException::notAMember();
            $target = UserId::fromString($command->targetId);

            $team->changeRole(UserId::fromString($command->actorId), $target, Role::from($command->role));
            $this->teams->save($team);
            $this->dispatchEvents($team);

            $member = $team->member($target) ?? throw IamException::memberNotFound();
            $user = $this->users->findById($target) ?? throw IamException::memberNotFound();

            return new MemberView($user->id->value, $user->name, $user->email->value, $member->role->value, $member->joinedAt);
        });
    }
}
