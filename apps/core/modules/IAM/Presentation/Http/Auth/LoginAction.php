<?php

declare(strict_types=1);

namespace Modules\IAM\Presentation\Http\Auth;

use Modules\IAM\Application\Command\Login;
use Modules\IAM\Application\Port\IssuedSession;
use Modules\IAM\Presentation\Http\AuthCookie;
use Modules\IAM\Presentation\Http\RateLimit;
use Modules\Shared\Application\CommandBus;
use Modules\Shared\Presentation\Http\JsonBody;
use Modules\Shared\Presentation\Validation\InputValidator;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints as Assert;

#[AsController]
final readonly class LoginAction
{
    public function __construct(
        private CommandBus $commands,
        private InputValidator $validator,
        private AuthCookie $cookie,
        #[Autowire(service: 'limiter.login')] private RateLimiterFactoryInterface $limiter,
    ) {
    }

    #[Route('/api/auth/login', name: 'auth_login', methods: ['POST'])]
    public function __invoke(Request $request): JsonResponse
    {
        $data = $this->validator->validate(JsonBody::from($request), new Assert\Collection([
            'email' => [new Assert\NotBlank(), new Assert\Type('string'), new Assert\Length(max: 254)],
            'password' => [new Assert\NotBlank(), new Assert\Type('string'), new Assert\Length(max: 4096)],
        ]));
        RateLimit::consume($this->limiter, $request->getClientIp().'|'.$data['email']);

        /** @var IssuedSession $session */
        $session = $this->commands->dispatch(new Login((string) $data['email'], (string) $data['password']));

        return $this->cookie->tokenResponse($session);
    }
}
