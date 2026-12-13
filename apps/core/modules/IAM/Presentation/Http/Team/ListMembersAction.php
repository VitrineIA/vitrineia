<?php

declare(strict_types=1);

namespace Modules\IAM\Presentation\Http\Team;

use Modules\IAM\Application\Query\ListMembers;
use Modules\IAM\Application\View\MemberView;
use Modules\IAM\Presentation\Http\IamPresenter;
use Modules\Shared\Application\QueryBus;
use Modules\Shared\Presentation\Http\JsonResponder;
use Modules\Shared\Presentation\Security\RequiresPermission;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final readonly class ListMembersAction
{
    public function __construct(private QueryBus $queries)
    {
    }

    #[Route('/api/stores/{storeId}/members', name: 'team_members', methods: ['GET'])]
    #[RequiresPermission('member.view')]
    public function __invoke(string $storeId): JsonResponse
    {
        /** @var list<MemberView> $members */
        $members = $this->queries->ask(new ListMembers($storeId));

        return JsonResponder::data(array_map(IamPresenter::member(...), $members));
    }
}
