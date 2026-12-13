<?php

declare(strict_types=1);

namespace Modules\IAM\Presentation\Http\Auth;

use Modules\IAM\Application\Command\ResendEmailVerification;
use Modules\IAM\Presentation\Http\Constraints;
use Modules\IAM\Presentation\Http\RateLimit;
use Modules\Shared\Application\CommandBus;
use Modules\Shared\Presentation\Http\JsonBody;
use Modules\Shared\Presentation\Http\JsonResponder;
use Modules\Shared\Presentation\Validation\InputValidator;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints as Assert;

#[AsController]
final readonly class ResendVerificationAction
{
    public function __construct(
        private CommandBus $commands,
        private InputValidator $validator,
        #[Autowire(service: 'limiter.email')] private RateLimiterFactoryInterface $limiter,
    ) {
    }

    #[Route('/api/auth/email/resend', name: 'auth_email_resend', methods: ['POST'])]
    public function __invoke(Request $request): Response
    {
        $data = $this->validator->validate(JsonBody::from($request), new Assert\Collection(['email' => Constraints::email()]));
        RateLimit::consume($this->limiter, $request->getClientIp().'|'.$data['email']);
        $this->commands->dispatch(new ResendEmailVerification((string) $data['email']));

        return JsonResponder::accepted();
    }
}
