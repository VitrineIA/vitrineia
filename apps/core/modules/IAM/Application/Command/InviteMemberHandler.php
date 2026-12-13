<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Command;

use Modules\IAM\Application\Port\AccountNotifier;
use Modules\IAM\Application\Port\StoreDirectory;
use Modules\IAM\Application\Support\SecretToken;
use Modules\IAM\Application\View\InvitationView;
use Modules\IAM\Domain\Exception\IamException;
use Modules\IAM\Domain\Invitation;
use Modules\IAM\Domain\Repository\InvitationRepository;
use Modules\IAM\Domain\Repository\TeamRepository;
use Modules\IAM\Domain\Repository\UserRepository;
use Modules\IAM\Domain\ValueObject\Role;
use Modules\IAM\Domain\ValueObject\UserId;
use Modules\Shared\Application\CommandHandler;
use Modules\Shared\Application\EventDispatcher;
use Modules\Shared\Application\EventDispatchingHandler;
use Modules\Shared\Application\TransactionManager;
use Modules\Shared\Domain\Clock;
use Modules\Shared\Domain\Email;
use Modules\Shared\Domain\StoreId;

final class InviteMemberHandler extends EventDispatchingHandler implements CommandHandler
{
    public function __construct(
        private readonly TeamRepository $teams,
        private readonly InvitationRepository $invitations,
        private readonly UserRepository $users,
        private readonly StoreDirectory $stores,
        private readonly AccountNotifier $notifier,
        private readonly TransactionManager $transaction,
        private readonly Clock $clock,
        EventDispatcher $dispatcher,
    ) {
        parent::__construct($dispatcher);
    }

    public function handle(InviteMember $command): InvitationView
    {
        $storeId = StoreId::fromString($command->storeId);
        $actorId = UserId::fromString($command->actorId);
        $email = new Email($command->email);
        $role = Role::from($command->role);
        $now = $this->clock->now();

        return $this->transaction->run(function () use ($storeId, $actorId, $email, $role, $now) {
            $team = $this->teams->findByStore($storeId) ?? throw IamException::notAMember();
            $team->assertCanInvite($actorId, $role);

            $existing = $this->users->findByEmail($email);
            if (null !== $existing && $team->isMember($existing->id)) {
                throw IamException::alreadyMember();
            }
            if (null !== $this->invitations->findPendingFor($storeId, $email, $now)) {
                throw IamException::invitationPending();
            }

            $token = SecretToken::generate();
            $invitation = Invitation::issue(
                $this->invitations->nextIdentity(), $storeId, $email, $role, $actorId, SecretToken::hash($token), $now,
            );
            $this->invitations->save($invitation);
            $this->dispatchEvents($invitation);

            $this->notify($invitation, $token, $actorId);

            return InvitationView::from($invitation, $now);
        });
    }

    private function notify(Invitation $invitation, string $token, UserId $actorId): void
    {
        $store = $this->stores->find($invitation->storeId);
        $inviter = $this->users->findById($actorId);
        $this->notifier->sendInvitation(
            $invitation->email,
            $store->name ?? 'sua loja',
            $inviter->name ?? 'Alguém da equipe',
            $invitation->role,
            $token,
            $invitation->expiresAt,
        );
    }
}
