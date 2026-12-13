<?php

declare(strict_types=1);

namespace Modules\IAM\Presentation\Http\Auth;

use Modules\IAM\Application\Command\VerifyEmail;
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
final readonly class VerifyEmailAction
{
    public function __construct(private CommandBus $commands, private InputValidator $validator)
    {
    }

    #[Route('/api/auth/email/verify', name: 'auth_email_verify', methods: ['POST'])]
    public function __invoke(Request $request): Response
    {
        $data = $this->validator->validate(JsonBody::from($request), new Assert\Collection(['token' => Constraints::token()]));
        $this->commands->dispatch(new VerifyEmail((string) $data['token']));

        return JsonResponder::noContent();
    }
}
