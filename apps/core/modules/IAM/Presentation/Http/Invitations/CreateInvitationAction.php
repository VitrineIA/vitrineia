<?php

declare(strict_types=1);

namespace Modules\IAM\Presentation\Http\Invitations;

use Modules\IAM\Application\Command\InviteMember;
use Modules\IAM\Application\View\InvitationView;
use Modules\IAM\Infrastructure\Security\SecurityUser;
use Modules\IAM\Presentation\Http\Constraints;
use Modules\IAM\Presentation\Http\IamPresenter;
use Modules\Shared\Application\CommandBus;
use Modules\Shared\Presentation\Http\JsonBody;
use Modules\Shared\Presentation\Http\JsonResponder;
use Modules\Shared\Presentation\Security\RequiresPermission;
use Modules\Shared\Presentation\Validation\InputValidator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * A permissão mínima é convidar Managers; convidar Owners é verificado no agregado Team.
 */
#[AsController]
final readonly class CreateInvitationAction
{
    public function __construct(private CommandBus $commands, private InputValidator $validator)
    {
    }

    #[Route('/api/stores/{storeId}/invitations', name: 'invitations_create', methods: ['POST'])]
    #[RequiresPermission('member.invite.manager')]
    public function __invoke(string $storeId, Request $request, #[CurrentUser] SecurityUser $user): JsonResponse
    {
        $data = $this->validator->validate(JsonBody::from($request), new Assert\Collection([
            'email' => Constraints::email(),
            'role' => Constraints::role(),
        ]));

        /** @var InvitationView $invitation */
        $invitation = $this->commands->dispatch(new InviteMember($storeId, $user->id->value, (string) $data['email'], (string) $data['role']));

        return JsonResponder::data(IamPresenter::invitation($invitation), 201);
    }
}
