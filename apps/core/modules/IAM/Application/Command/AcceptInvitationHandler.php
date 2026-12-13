<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Command;

use Modules\IAM\Application\Port\StoreDirectory;
use Modules\IAM\Application\Support\SecretToken;
use Modules\IAM\Application\View\MembershipView;
use Modules\IAM\Domain\Exception\IamException;
use Modules\IAM\Domain\Repository\InvitationRepository;
use Modules\IAM\Domain\Repository\TeamRepository;
use Modules\IAM\Domain\Repository\UserRepository;
use Modules\IAM\Domain\ValueObject\UserId;
use Modules\Shared\Application\CommandHandler;
use Modules\Shared\Application\EventDispatcher;
use Modules\Shared\Application\EventDispatchingHandler;
use Modules\Shared\Application\TransactionManager;
use Modules\Shared\Domain\Clock;

final class AcceptInvitationHandler extends EventDispatchingHandler implements CommandHandler
{
    public function __construct(
        private readonly InvitationRepository $invitations,
        private readonly TeamRepository $teams,
        private readonly UserRepository $users,
        private readonly StoreDirectory $stores,
        private readonly TransactionManager $transaction,
        private readonly Clock $clock,
        EventDispatcher $dispatcher,
    ) {
        parent::__construct($dispatcher);
    }

    public function handle(AcceptInvitation $command): MembershipView
    {
        $now = $this->clock->now();

        return $this->transaction->run(function () use ($command, $now) {
            $invitation = $this->invitations->findByTokenHash(SecretToken::hash($command->token))
                ?? throw IamException::invitationNotFound();
            $user = $this->users->findById(UserId::fromString($command->userId)) ?? throw IamException::userNotFound();
            $team = $this->teams->findByStore($invitation->storeId) ?? throw IamException::invitationNotFound();

            if ($team->isMember($user->id)) {
                throw IamException::alreadyMember();
            }

            $invitation->accept($user->id, $user->email, $now);
            $team->addMember($user->id, $invitation->role, $now);
            $user->verifyEmail($now); // recebeu o convite no próprio e-mail

            $this->invitations->save($invitation);
            $this->teams->save($team);
            $this->users->save($user);
            $this->dispatchEvents($invitation, $team, $user);

            $store = $this->stores->find($invitation->storeId);

            return MembershipView::of(
                $invitation->storeId->value,
                $store->name ?? '',
                $store->slug ?? '',
                $invitation->role,
            );
        });
    }
}
