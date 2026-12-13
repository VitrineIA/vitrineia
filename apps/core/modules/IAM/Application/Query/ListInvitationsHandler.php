<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Query;

use Modules\IAM\Application\View\InvitationView;
use Modules\IAM\Domain\Invitation;
use Modules\IAM\Domain\Repository\InvitationRepository;
use Modules\Shared\Application\QueryHandler;
use Modules\Shared\Domain\Clock;
use Modules\Shared\Domain\StoreId;

final readonly class ListInvitationsHandler implements QueryHandler
{
    public function __construct(
        private InvitationRepository $invitations,
        private Clock $clock,
    ) {
    }

    /** @return list<InvitationView> */
    public function handle(ListInvitations $query): array
    {
        $now = $this->clock->now();

        return array_map(
            static fn (Invitation $invitation) => InvitationView::from($invitation, $now),
            $this->invitations->listPending(StoreId::fromString($query->storeId), $now),
        );
    }
}
