<?php

declare(strict_types=1);

namespace Modules\IAM\Presentation\Http\Invitations;

use Modules\IAM\Application\Command\ResendInvitation;
use Modules\IAM\Application\View\InvitationView;
use Modules\IAM\Infrastructure\Security\SecurityUser;
use Modules\IAM\Presentation\Http\IamPresenter;
use Modules\Shared\Application\CommandBus;
use Modules\Shared\Domain\Identity;
use Modules\Shared\Presentation\Http\ApiException;
use Modules\Shared\Presentation\Http\JsonResponder;
use Modules\Shared\Presentation\Security\RequiresPermission;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[AsController]
final readonly class ResendInvitationAction
{
    public function __construct(private CommandBus $commands)
    {
    }

    #[Route('/api/stores/{storeId}/invitations/{invitationId}/resend', name: 'invitations_resend', methods: ['POST'])]
    #[RequiresPermission('member.invite.manager')]
    public function __invoke(string $storeId, string $invitationId, #[CurrentUser] SecurityUser $user): JsonResponse
    {
        if (!Identity::isValid($invitationId)) {
            throw ApiException::notFound('Convite não encontrado.');
        }
        /** @var InvitationView $invitation */
        $invitation = $this->commands->dispatch(new ResendInvitation($storeId, $user->id->value, $invitationId));

        return JsonResponder::data(IamPresenter::invitation($invitation));
    }
}
