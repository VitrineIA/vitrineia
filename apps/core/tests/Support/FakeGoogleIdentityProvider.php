<?php

declare(strict_types=1);

namespace Tests\Support;

use Modules\IAM\Application\Port\GoogleAuthFailed;
use Modules\IAM\Application\Port\GoogleIdentityProvider;
use Modules\IAM\Application\Port\GoogleProfile;

/**
 * Google falso: o teste define qual perfil o "code" devolve. Valida PKCE e nonce como o real.
 */
final class FakeGoogleIdentityProvider implements GoogleIdentityProvider
{
    /** @var array<string, GoogleProfile> */
    private array $profiles = [];
    /** @var array<string, array{challenge: string, nonce: string}> */
    private array $issued = [];
    private ?string $lastState = null;

    public function authorizationUrl(string $state, string $nonce, string $codeChallenge): string
    {
        $this->issued[$state] = ['challenge' => $codeChallenge, 'nonce' => $nonce];
        $this->lastState = $state;

        return 'https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => 'test-google-client-id',
            'state' => $state,
            'nonce' => $nonce,
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
        ]);
    }

    public function willReturn(string $code, GoogleProfile $profile): void
    {
        $this->profiles[$code] = $profile;
    }

    public function lastState(): ?string
    {
        return $this->lastState;
    }

    public function fetchProfile(string $code, string $codeVerifier, string $expectedNonce): GoogleProfile
    {
        $issued = null;
        foreach ($this->issued as $data) {
            if ($data['nonce'] === $expectedNonce) {
                $issued = $data;
            }
        }
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');
        if (null === $issued || $issued['challenge'] !== $challenge) {
            throw new GoogleAuthFailed('PKCE or nonce mismatch.');
        }

        return $this->profiles[$code] ?? throw new GoogleAuthFailed('Unknown code.');
    }
}
