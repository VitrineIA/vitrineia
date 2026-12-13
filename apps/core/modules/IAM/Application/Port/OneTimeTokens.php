<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Port;

use Modules\IAM\Domain\ValueObject\UserId;

/**
 * Tokens de uso único enviados por e-mail (verificação de e-mail, redefinição de senha).
 * Guardados apenas como hash.
 */
interface OneTimeTokens
{
    public const string EMAIL_VERIFICATION = 'email_verification';
    public const string PASSWORD_RESET = 'password_reset';

    /** Invalida os tokens anteriores do mesmo propósito e devolve o novo token em claro. */
    public function issue(UserId $userId, string $purpose, \DateInterval $timeToLive): string;

    /** Consome o token (uso único). Devolve o dono ou null se inválido, usado ou expirado. */
    public function consume(string $purpose, string $plainToken): ?UserId;
}
