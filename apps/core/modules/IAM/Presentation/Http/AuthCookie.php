<?php

declare(strict_types=1);

namespace Modules\IAM\Presentation\Http;

use Modules\IAM\Application\Port\IssuedSession;
use Modules\Shared\Presentation\Http\ApiException;
use Modules\Shared\Presentation\Http\JsonResponder;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cookie do refresh token (ADR 0005): HttpOnly, SameSite=Lax, Path=/api/auth.
 */
final readonly class AuthCookie
{
    public const string NAME = 'vitrineia_refresh';
    private const string PATH = '/api/auth';

    public function __construct(
        #[Autowire('%env(bool:AUTH_COOKIE_SECURE)%')] private bool $secure,
        #[Autowire('%env(AUTH_COOKIE_DOMAIN)%')] private string $domain,
        #[Autowire('%env(FRONTEND_URL)%')] private string $frontendUrl,
    ) {
    }

    public function read(Request $request): ?string
    {
        $value = $request->cookies->get(self::NAME);

        return \is_string($value) && '' !== $value ? $value : null;
    }

    public function attach(Response $response, IssuedSession $session): void
    {
        $response->headers->setCookie(Cookie::create(self::NAME)
            ->withValue($session->refreshToken)
            ->withExpires($session->refreshExpiresAt)
            ->withPath(self::PATH)
            ->withDomain('' === $this->domain ? null : $this->domain)
            ->withSecure($this->secure)
            ->withHttpOnly(true)
            ->withSameSite(Cookie::SAMESITE_LAX));
    }

    public function clear(Response $response): void
    {
        $response->headers->clearCookie(self::NAME, self::PATH, '' === $this->domain ? null : $this->domain, $this->secure, true, Cookie::SAMESITE_LAX);
    }

    public function tokenResponse(IssuedSession $session): JsonResponse
    {
        $response = JsonResponder::json([
            'accessToken' => $session->accessToken,
            'tokenType' => 'Bearer',
            'expiresIn' => $session->expiresIn,
        ]);
        $response->headers->set('Cache-Control', 'no-store');
        $this->attach($response, $session);

        return $response;
    }

    /**
     * Rotas que usam o cookie só aceitam requisições vindas do front (defesa contra CSRF).
     */
    public function assertTrustedOrigin(Request $request): void
    {
        $origin = $request->headers->get('Origin');
        if (null !== $origin && rtrim($origin, '/') !== rtrim($this->frontendUrl, '/')) {
            throw ApiException::forbidden('Origem não permitida.');
        }
    }
}
