<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Command;

use Modules\IAM\Application\Port\AccountNotifier;
use Modules\IAM\Application\Port\StoreDirectory;
use Modules\IAM\Application\Support\SecretToken;
use Modules\IAM\Application\View\InvitationView;
use Modules\IAM\Domain\Exception\IamException;
use Modules\IAM\Domain\Repository\InvitationRepository;
use Modules\IAM\Domain\Repository\TeamRepository;
use Modules\IAM\Domain\Repository\UserRepository;
use Modules\IAM\Domain\ValueObject\InvitationId;
use Modules\IAM\Domain\ValueObject\UserId;
use Modules\Shared\Application\CommandHandler;
use Modules\Shared\Application\EventDispatcher;
use Modules\Shared\Application\EventDispatchingHandler;
use Modules\Shared\Application\TransactionManager;
use Modules\Shared\Domain\Clock;
use Modules\Shared\Domain\StoreId;

final class ResendInvitationHandler extends EventDispatchingHandler implements CommandHandler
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

    public function handle(ResendInvitation $command): InvitationView
    {
        $storeId = StoreId::fromString($command->storeId);
        $actorId = UserId::fromString($command->actorId);
        $now = $this->clock->now();

        return $this->transaction->run(function () use ($command, $storeId, $actorId, $now) {
            $invitation = $this->invitations->findById(InvitationId::fromString($command->invitationId));
            if (null === $invitation || !$invitation->storeId->equals($storeId)) {
                throw IamException::invitationNotFound();
            }
            $team = $this->teams->findByStore($storeId) ?? throw IamException::notAMember();
            $team->assertCanInvite($actorId, $invitation->role);

            $token = SecretToken::generate();
            $invitation->resend($actorId, SecretToken::hash($token), $now);
            $this->invitations->save($invitation);
            $this->dispatchEvents($invitation);

            $this->notifier->sendInvitation(
                $invitation->email,
                $this->stores->find($storeId)->name ?? 'sua loja',
                $this->users->findById($actorId)->name ?? 'Alguém da equipe',
                $invitation->role,
                $token,
                $invitation->expiresAt,
            );

            return InvitationView::from($invitation, $now);
        });
    }
}
