<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Command;

use Modules\IAM\Domain\Exception\IamException;
use Modules\IAM\Domain\Repository\InvitationRepository;
use Modules\IAM\Domain\Repository\TeamRepository;
use Modules\IAM\Domain\ValueObject\InvitationId;
use Modules\IAM\Domain\ValueObject\UserId;
use Modules\Shared\Application\CommandHandler;
use Modules\Shared\Application\EventDispatcher;
use Modules\Shared\Application\EventDispatchingHandler;
use Modules\Shared\Application\TransactionManager;
use Modules\Shared\Domain\Clock;
use Modules\Shared\Domain\StoreId;

final class RevokeInvitationHandler extends EventDispatchingHandler implements CommandHandler
{
    public function __construct(
        private readonly TeamRepository $teams,
        private readonly InvitationRepository $invitations,
        private readonly TransactionManager $transaction,
        private readonly Clock $clock,
        EventDispatcher $dispatcher,
    ) {
        parent::__construct($dispatcher);
    }

    public function handle(RevokeInvitation $command): void
    {
        $storeId = StoreId::fromString($command->storeId);
        $actorId = UserId::fromString($command->actorId);

        $this->transaction->run(function () use ($command, $storeId, $actorId): void {
            $invitation = $this->invitations->findById(InvitationId::fromString($command->invitationId));
            if (null === $invitation || !$invitation->storeId->equals($storeId)) {
                throw IamException::invitationNotFound();
            }
            $team = $this->teams->findByStore($storeId) ?? throw IamException::notAMember();
            $team->assertCanInvite($actorId, $invitation->role);

            $invitation->revoke($actorId, $this->clock->now());
            $this->invitations->save($invitation);
            $this->dispatchEvents($invitation);
        });
    }
}
