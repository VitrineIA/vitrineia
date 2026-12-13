<?php

declare(strict_types=1);

namespace Modules\IAM\Presentation\Http\Team;

use Modules\IAM\Application\Command\RemoveMember;
use Modules\IAM\Infrastructure\Security\SecurityUser;
use Modules\Shared\Application\CommandBus;
use Modules\Shared\Domain\Identity;
use Modules\Shared\Presentation\Http\ApiException;
use Modules\Shared\Presentation\Http\JsonResponder;
use Modules\Shared\Presentation\Security\RequiresPermission;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/**
 * Owner remove qualquer membro; Manager remove apenas Managers (regra no agregado Team).
 */
#[AsController]
final readonly class RemoveMemberAction
{
    public function __construct(private CommandBus $commands)
    {
    }

    #[Route('/api/stores/{storeId}/members/{userId}', name: 'team_member_remove', methods: ['DELETE'])]
    #[RequiresPermission('member.remove.manager')]
    public function __invoke(string $storeId, string $userId, #[CurrentUser] SecurityUser $user): Response
    {
        if (!Identity::isValid($userId)) {
            throw ApiException::notFound('Membro não encontrado.');
        }
        $this->commands->dispatch(new RemoveMember($storeId, $user->id->value, $userId));

        return JsonResponder::noContent();
    }
}
