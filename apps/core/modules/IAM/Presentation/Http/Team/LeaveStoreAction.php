<?php

declare(strict_types=1);

namespace Modules\IAM\Presentation\Http\Team;

use Modules\IAM\Application\Command\LeaveStore;
use Modules\IAM\Infrastructure\Security\SecurityUser;
use Modules\Shared\Application\CommandBus;
use Modules\Shared\Presentation\Http\JsonResponder;
use Modules\Shared\Presentation\Security\RequiresPermission;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[AsController]
final readonly class LeaveStoreAction
{
    public function __construct(private CommandBus $commands)
    {
    }

    #[Route('/api/stores/{storeId}/leave', name: 'team_leave', methods: ['POST'])]
    #[RequiresPermission('store.view')]
    public function __invoke(string $storeId, #[CurrentUser] SecurityUser $user): Response
    {
        $this->commands->dispatch(new LeaveStore($storeId, $user->id->value));

        return JsonResponder::noContent();
    }
}
