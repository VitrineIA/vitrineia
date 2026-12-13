<?php

declare(strict_types=1);

namespace Modules\IAM\Presentation\Http\Google;

use Modules\IAM\Application\Command\CompleteGoogleAuth;
use Modules\IAM\Application\View\GoogleAuthResult;
use Modules\IAM\Presentation\Http\AuthCookie;
use Modules\Shared\Application\CommandBus;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Volta do Google no navegador: define o cookie de refresh (login) e redireciona para o front.
 */
#[AsController]
final readonly class GoogleCallbackAction
{
    public function __construct(
        private CommandBus $commands,
        private AuthCookie $cookie,
        #[Autowire('%env(FRONTEND_URL)%')] private string $frontendUrl,
    ) {
    }

    #[Route('/api/auth/google/callback', name: 'auth_google_callback', methods: ['GET'])]
    public function __invoke(Request $request): RedirectResponse
    {
        /** @var GoogleAuthResult $result */
        $result = $this->commands->dispatch(new CompleteGoogleAuth(
            (string) $request->query->get('state', ''),
            $request->query->has('code') ? (string) $request->query->get('code') : null,
            $request->query->has('error') ? (string) $request->query->get('error') : null,
        ));

        $query = array_filter([
            'status' => $result->success ? 'success' : 'error',
            'reason' => $result->reason,
            'intent' => $result->intent,
            'redirectTo' => $result->redirectTo,
        ], static fn ($value) => null !== $value);

        $response = new RedirectResponse(rtrim($this->frontendUrl, '/').'/auth/callback?'.http_build_query($query));
        $response->headers->set('Cache-Control', 'no-store');
        if (null !== $result->session) {
            $this->cookie->attach($response, $result->session);
        }

        return $response;
    }
}
