<?php

declare(strict_types=1);

namespace Modules\IAM\Presentation\Http\Auth;

use Modules\IAM\Application\Command\RegisterUser;
use Modules\IAM\Application\View\UserView;
use Modules\IAM\Presentation\Http\Constraints;
use Modules\IAM\Presentation\Http\IamPresenter;
use Modules\IAM\Presentation\Http\RateLimit;
use Modules\Shared\Application\CommandBus;
use Modules\Shared\Presentation\Http\JsonBody;
use Modules\Shared\Presentation\Http\JsonResponder;
use Modules\Shared\Presentation\Validation\InputValidator;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints as Assert;

#[AsController]
final readonly class RegisterAction
{
    public function __construct(
        private CommandBus $commands,
        private InputValidator $validator,
        #[Autowire(service: 'limiter.register')] private RateLimiterFactoryInterface $limiter,
    ) {
    }

    #[Route('/api/auth/register', name: 'auth_register', methods: ['POST'])]
    public function __invoke(Request $request): JsonResponse
    {
        RateLimit::consume($this->limiter, (string) $request->getClientIp());

        $data = $this->validator->validate(JsonBody::from($request), new Assert\Collection([
            'name' => [new Assert\NotBlank(), new Assert\Type('string'), new Assert\Length(min: 2, max: 120)],
            'email' => Constraints::email(),
            'password' => Constraints::newPassword(),
            'invitationToken' => new Assert\Optional([new Assert\Type('string'), new Assert\Length(max: 512)]),
        ]));

        /** @var UserView $user */
        $user = $this->commands->dispatch(new RegisterUser(
            (string) $data['name'],
            (string) $data['email'],
            (string) $data['password'],
            isset($data['invitationToken']) ? (string) $data['invitationToken'] : null,
        ));

        return JsonResponder::data(IamPresenter::user($user), 201);
    }
}
