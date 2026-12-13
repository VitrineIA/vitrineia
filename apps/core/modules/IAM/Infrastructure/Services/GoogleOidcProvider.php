<?php

declare(strict_types=1);

namespace Modules\IAM\Infrastructure\Services;

use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Modules\IAM\Application\Port\GoogleAuthFailed;
use Modules\IAM\Application\Port\GoogleIdentityProvider;
use Modules\IAM\Application\Port\GoogleProfile;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * OpenID Connect com Google: Authorization Code + PKCE, validação completa do ID token.
 */
final readonly class GoogleOidcProvider implements GoogleIdentityProvider
{
    private const string AUTH_URL = 'https://accounts.google.com/o/oauth2/v2/auth';
    private const string TOKEN_URL = 'https://oauth2.googleapis.com/token';
    private const string JWKS_URL = 'https://www.googleapis.com/oauth2/v3/certs';
    private const array ISSUERS = ['https://accounts.google.com', 'accounts.google.com'];

    public function __construct(
        private HttpClientInterface $http,
        private CacheInterface $cache,
        #[Autowire('%env(GOOGLE_CLIENT_ID)%')] private string $clientId,
        #[Autowire('%env(GOOGLE_CLIENT_SECRET)%')] private string $clientSecret,
        #[Autowire('%env(API_URL)%')] private string $apiUrl,
    ) {
    }

    public function authorizationUrl(string $state, string $nonce, string $codeChallenge): string
    {
        if ('' === $this->clientId) {
            throw new \LogicException('GOOGLE_CLIENT_ID is not configured.');
        }

        return self::AUTH_URL.'?'.http_build_query([
            'client_id' => $this->clientId,
            'redirect_uri' => $this->redirectUri(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'nonce' => $nonce,
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
            'prompt' => 'select_account',
            'access_type' => 'online',
        ]);
    }

    public function fetchProfile(string $code, string $codeVerifier, string $expectedNonce): GoogleProfile
    {
        try {
            $response = $this->http->request('POST', self::TOKEN_URL, ['body' => [
                'code' => $code,
                'client_id' => $this->clientId,
                'client_secret' => $this->clientSecret,
                'redirect_uri' => $this->redirectUri(),
                'grant_type' => 'authorization_code',
                'code_verifier' => $codeVerifier,
            ]])->toArray();
        } catch (\Throwable $exception) {
            throw new GoogleAuthFailed('Token exchange failed.', previous: $exception);
        }

        $idToken = $response['id_token'] ?? null;
        if (!\is_string($idToken)) {
            throw new GoogleAuthFailed('Missing id_token.');
        }

        try {
            JWT::$leeway = 60;
            $claims = JWT::decode($idToken, JWK::parseKeySet($this->jwks()));
        } catch (\Throwable $exception) {
            throw new GoogleAuthFailed('Invalid id_token.', previous: $exception);
        }

        if (!\in_array($claims->iss ?? null, self::ISSUERS, true)
            || ($claims->aud ?? null) !== $this->clientId
            || !\is_string($claims->sub ?? null)
            || !\is_string($claims->email ?? null)
            || !hash_equals($expectedNonce, (string) ($claims->nonce ?? ''))) {
            throw new GoogleAuthFailed('id_token claims rejected.');
        }

        return new GoogleProfile(
            $claims->sub,
            $claims->email,
            true === ($claims->email_verified ?? false) || 'true' === ($claims->email_verified ?? null),
            \is_string($claims->name ?? null) ? $claims->name : '',
        );
    }

    private function redirectUri(): string
    {
        return rtrim($this->apiUrl, '/').'/api/auth/google/callback';
    }

    /**
     * @return array<string, mixed>
     */
    private function jwks(): array
    {
        return $this->cache->get('iam.google.jwks', function (ItemInterface $item): array {
            $item->expiresAfter(3600);

            return $this->http->request('GET', self::JWKS_URL)->toArray();
        });
    }
}
