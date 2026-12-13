<?php

declare(strict_types=1);

namespace Modules\IAM\Presentation\Http\Auth;

use Modules\IAM\Application\Command\RefreshSession;
use Modules\IAM\Application\Port\IssuedSession;
use Modules\IAM\Presentation\Http\AuthCookie;
use Modules\Shared\Application\CommandBus;
use Modules\Shared\Presentation\Http\JsonResponder;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final readonly class RefreshAction
{
    public function __construct(private CommandBus $commands, private AuthCookie $cookie)
    {
    }

    #[Route('/api/auth/refresh', name: 'auth_refresh', methods: ['POST'])]
    public function __invoke(Request $request): Response
    {
        $this->cookie->assertTrustedOrigin($request);
        $token = $this->cookie->read($request);

        /** @var IssuedSession|null $session */
        $session = null === $token ? null : $this->commands->dispatch(new RefreshSession($token));
        if (null === $session) {
            $response = JsonResponder::error('unauthenticated', 'Sessão expirada. Entre novamente.', 401);
            $this->cookie->clear($response);

            return $response;
        }

        return $this->cookie->tokenResponse($session);
    }
}
