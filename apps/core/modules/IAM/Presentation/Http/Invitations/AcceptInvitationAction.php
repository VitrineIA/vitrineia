<?php

declare(strict_types=1);

namespace Modules\IAM\Presentation\Http\Invitations;

use Modules\IAM\Application\Command\AcceptInvitation;
use Modules\IAM\Application\View\MembershipView;
use Modules\IAM\Infrastructure\Security\SecurityUser;
use Modules\IAM\Presentation\Http\IamPresenter;
use Modules\Shared\Application\CommandBus;
use Modules\Shared\Presentation\Http\JsonResponder;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[AsController]
final readonly class AcceptInvitationAction
{
    public function __construct(private CommandBus $commands)
    {
    }

    #[Route('/api/invitations/{token}/accept', name: 'invitations_accept', methods: ['POST'], requirements: ['token' => '[A-Za-z0-9_\-]{16,128}'])]
    public function __invoke(string $token, #[CurrentUser] SecurityUser $user): JsonResponse
    {
        /** @var MembershipView $membership */
        $membership = $this->commands->dispatch(new AcceptInvitation($token, $user->id->value));

        return JsonResponder::data(IamPresenter::membership($membership));
    }
}
