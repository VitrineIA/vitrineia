<?php

declare(strict_types=1);

namespace Modules\IAM\Infrastructure\Security;

use Modules\IAM\Infrastructure\Services\JwtSessionTokens;
use Modules\Shared\Presentation\Http\JsonResponder;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;

final class JwtAuthenticator extends AbstractAuthenticator implements AuthenticationEntryPointInterface
{
    public function __construct(private readonly JwtSessionTokens $tokens)
    {
    }

    public function supports(Request $request): bool
    {
        return str_starts_with((string) $request->headers->get('Authorization'), 'Bearer ');
    }

    public function authenticate(Request $request): SelfValidatingPassport
    {
        $token = substr((string) $request->headers->get('Authorization'), 7);
        $userId = $this->tokens->verifyAccessToken(trim($token))
            ?? throw new CustomUserMessageAuthenticationException('Invalid token.');

        return new SelfValidatingPassport(new UserBadge($userId->value, static fn () => new SecurityUser($userId)));
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        return null;
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): Response
    {
        return JsonResponder::error('unauthenticated', 'Sessão inválida ou expirada.', 401);
    }

    public function start(Request $request, ?AuthenticationException $authenticationException = null): Response
    {
        return JsonResponder::error('unauthenticated', 'Autenticação necessária.', 401);
    }
}
