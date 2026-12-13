<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Port;

interface GoogleIdentityProvider
{
    public function authorizationUrl(string $state, string $nonce, string $codeChallenge): string;

    /**
     * Troca o code pelo ID token, valida assinatura, emissor, audiência, expiração e nonce.
     *
     * @throws GoogleAuthFailed
     */
    public function fetchProfile(string $code, string $codeVerifier, string $expectedNonce): GoogleProfile;
}
