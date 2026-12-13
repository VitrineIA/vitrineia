<?php

declare(strict_types=1);

namespace Modules\IAM\Presentation\Http\Invitations;

use Modules\IAM\Application\Command\RevokeInvitation;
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

#[AsController]
final readonly class RevokeInvitationAction
{
    public function __construct(private CommandBus $commands)
    {
    }

    #[Route('/api/stores/{storeId}/invitations/{invitationId}', name: 'invitations_revoke', methods: ['DELETE'])]
    #[RequiresPermission('member.invite.manager')]
    public function __invoke(string $storeId, string $invitationId, #[CurrentUser] SecurityUser $user): Response
    {
        if (!Identity::isValid($invitationId)) {
            throw ApiException::notFound('Convite não encontrado.');
        }
        $this->commands->dispatch(new RevokeInvitation($storeId, $user->id->value, $invitationId));

        return JsonResponder::noContent();
    }
}
