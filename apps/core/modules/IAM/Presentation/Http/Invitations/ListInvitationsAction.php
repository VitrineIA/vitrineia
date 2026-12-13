<?php

declare(strict_types=1);

namespace Modules\IAM\Presentation\Http\Invitations;

use Modules\IAM\Application\Query\ListInvitations;
use Modules\IAM\Application\View\InvitationView;
use Modules\IAM\Presentation\Http\IamPresenter;
use Modules\Shared\Application\QueryBus;
use Modules\Shared\Presentation\Http\JsonResponder;
use Modules\Shared\Presentation\Security\RequiresPermission;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final readonly class ListInvitationsAction
{
    public function __construct(private QueryBus $queries)
    {
    }

    #[Route('/api/stores/{storeId}/invitations', name: 'invitations_list', methods: ['GET'])]
    #[RequiresPermission('member.view')]
    public function __invoke(string $storeId): JsonResponse
    {
        /** @var list<InvitationView> $invitations */
        $invitations = $this->queries->ask(new ListInvitations($storeId));

        return JsonResponder::data(array_map(IamPresenter::invitation(...), $invitations));
    }
}
