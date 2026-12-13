<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Port;

use Modules\IAM\Domain\ValueObject\UserId;

/**
 * Emissão de access token (JWT curto) e refresh token rotativo. Ver ADR 0005.
 */
interface SessionTokens
{
    public function issue(UserId $userId): IssuedSession;

    /**
     * Troca um refresh token válido por uma nova sessão. Reuso de token já rotacionado revoga a família.
     * Devolve null se o token for inválido.
     */
    public function rotate(string $refreshToken): ?IssuedSession;

    public function revoke(string $refreshToken): void;

    public function revokeAll(UserId $userId, ?string $exceptRefreshToken = null): void;
}
