<?php

declare(strict_types=1);

namespace Modules\IAM\Presentation\Http\Me;

use Modules\IAM\Application\Command\ChangePassword;
use Modules\IAM\Infrastructure\Security\SecurityUser;
use Modules\IAM\Presentation\Http\AuthCookie;
use Modules\IAM\Presentation\Http\Constraints;
use Modules\Shared\Application\CommandBus;
use Modules\Shared\Presentation\Http\JsonBody;
use Modules\Shared\Presentation\Http\JsonResponder;
use Modules\Shared\Presentation\Validation\InputValidator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Validator\Constraints as Assert;

#[AsController]
final readonly class ChangePasswordAction
{
    public function __construct(private CommandBus $commands, private InputValidator $validator, private AuthCookie $cookie)
    {
    }

    #[Route('/api/me/password', name: 'me_password', methods: ['POST'])]
    public function __invoke(Request $request, #[CurrentUser] SecurityUser $user): Response
    {
        $data = $this->validator->validate(JsonBody::from($request), new Assert\Collection([
            'currentPassword' => new Assert\Optional([new Assert\Type('string'), new Assert\Length(max: 4096)]),
            'newPassword' => Constraints::newPassword(),
        ]));

        $this->commands->dispatch(new ChangePassword(
            $user->id->value,
            isset($data['currentPassword']) ? (string) $data['currentPassword'] : null,
            (string) $data['newPassword'],
            $this->cookie->read($request),
        ));

        return JsonResponder::noContent();
    }
}
