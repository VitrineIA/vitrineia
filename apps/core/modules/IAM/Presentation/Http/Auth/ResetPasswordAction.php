<?php

declare(strict_types=1);

namespace Modules\IAM\Presentation\Http\Auth;

use Modules\IAM\Application\Command\ResetPassword;
use Modules\IAM\Presentation\Http\Constraints;
use Modules\Shared\Application\CommandBus;
use Modules\Shared\Presentation\Http\JsonBody;
use Modules\Shared\Presentation\Http\JsonResponder;
use Modules\Shared\Presentation\Validation\InputValidator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints as Assert;

#[AsController]
final readonly class ResetPasswordAction
{
    public function __construct(private CommandBus $commands, private InputValidator $validator)
    {
    }

    #[Route('/api/auth/password/reset', name: 'auth_password_reset', methods: ['POST'])]
    public function __invoke(Request $request): Response
    {
        $data = $this->validator->validate(JsonBody::from($request), new Assert\Collection([
            'token' => Constraints::token(),
            'password' => Constraints::newPassword(),
        ]));
        $this->commands->dispatch(new ResetPassword((string) $data['token'], (string) $data['password']));

        return JsonResponder::noContent();
    }
}
