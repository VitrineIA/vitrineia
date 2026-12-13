<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Query;

use Modules\IAM\Application\Port\StoreDirectory;
use Modules\IAM\Application\Support\SecretToken;
use Modules\IAM\Application\View\InvitationPreview;
use Modules\IAM\Domain\Exception\IamException;
use Modules\IAM\Domain\Repository\InvitationRepository;
use Modules\IAM\Domain\Repository\UserRepository;
use Modules\Shared\Application\QueryHandler;
use Modules\Shared\Domain\Clock;

final readonly class PreviewInvitationHandler implements QueryHandler
{
    public function __construct(
        private InvitationRepository $invitations,
        private UserRepository $users,
        private StoreDirectory $stores,
        private Clock $clock,
    ) {
    }

    public function handle(PreviewInvitation $query): InvitationPreview
    {
        $invitation = $this->invitations->findByTokenHash(SecretToken::hash($query->token))
            ?? throw IamException::invitationNotFound();

        return new InvitationPreview(
            $this->stores->find($invitation->storeId)->name ?? '',
            $invitation->email->value,
            $invitation->role->value,
            $invitation->statusAt($this->clock->now())->value,
            $invitation->expiresAt,
            null !== $this->users->findByEmail($invitation->email),
        );
    }
}
