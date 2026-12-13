<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Port;

use Modules\IAM\Domain\ValueObject\UserId;

/**
 * Guarda o estado de um fluxo OAuth (state, nonce, PKCE) entre a ida ao provedor e o callback.
 */
interface OAuthStateStore
{
    public function start(string $provider, string $intent, ?UserId $userId, ?string $invitationToken, ?string $redirectTo): OAuthStart;

    /** Consome o state (uso único, expira em 10 minutos). */
    public function consume(string $provider, string $state): ?OAuthPending;
}
