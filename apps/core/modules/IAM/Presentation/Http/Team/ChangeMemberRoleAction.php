<?php

declare(strict_types=1);

namespace Modules\IAM\Presentation\Http\Team;

use Modules\IAM\Application\Command\ChangeMemberRole;
use Modules\IAM\Application\View\MemberView;
use Modules\IAM\Infrastructure\Security\SecurityUser;
use Modules\IAM\Presentation\Http\Constraints;
use Modules\IAM\Presentation\Http\IamPresenter;
use Modules\Shared\Application\CommandBus;
use Modules\Shared\Domain\Identity;
use Modules\Shared\Presentation\Http\ApiException;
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

#[AsController]
final readonly class ChangeMemberRoleAction
{
    public function __construct(private CommandBus $commands, private InputValidator $validator)
    {
    }

    #[Route('/api/stores/{storeId}/members/{userId}', name: 'team_member_role', methods: ['PATCH'])]
    #[RequiresPermission('member.role.change')]
    public function __invoke(string $storeId, string $userId, Request $request, #[CurrentUser] SecurityUser $user): JsonResponse
    {
        if (!Identity::isValid($userId)) {
            throw ApiException::notFound('Membro não encontrado.');
        }
        $data = $this->validator->validate(JsonBody::from($request), new Assert\Collection(['role' => Constraints::role()]));

        /** @var MemberView $member */
        $member = $this->commands->dispatch(new ChangeMemberRole($storeId, $user->id->value, $userId, (string) $data['role']));

        return JsonResponder::data(IamPresenter::member($member));
    }
}
