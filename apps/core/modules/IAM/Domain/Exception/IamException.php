<?php

declare(strict_types=1);

namespace Modules\IAM\Domain\Exception;

use Modules\Shared\Domain\DomainException;
use Modules\Shared\Domain\ErrorKind;

final class IamException extends DomainException
{
    private function __construct(
        private readonly string $code_,
        string $message,
        private readonly ErrorKind $kind,
    ) {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return $this->code_;
    }

    public function kind(): ErrorKind
    {
        return $this->kind;
    }

    public static function emailTaken(): self
    {
        return new self('email_taken', 'Já existe uma conta com este e-mail.', ErrorKind::Conflict);
    }

    public static function invalidCredentials(): self
    {
        return new self('invalid_credentials', 'E-mail ou senha incorretos.', ErrorKind::Unauthenticated);
    }

    public static function invalidToken(): self
    {
        return new self('invalid_token', 'Link inválido ou expirado. Solicite um novo.', ErrorKind::Invalid);
    }

    public static function emailNotVerified(): self
    {
        return new self('email_not_verified', 'Confirme seu e-mail antes de continuar.', ErrorKind::Forbidden);
    }

    public static function userNotFound(): self
    {
        return new self('not_found', 'Usuário não encontrado.', ErrorKind::NotFound);
    }

    public static function notAMember(): self
    {
        return new self('not_found', 'Loja não encontrada.', ErrorKind::NotFound);
    }

    public static function memberNotFound(): self
    {
        return new self('not_found', 'Membro não encontrado.', ErrorKind::NotFound);
    }

    public static function forbidden(): self
    {
        return new self('forbidden', 'Você não tem permissão para esta ação.', ErrorKind::Forbidden);
    }

    public static function lastOwner(): self
    {
        return new self('last_owner', 'A loja precisa ter pelo menos um Owner. Promova outra pessoa antes.', ErrorKind::Conflict);
    }

    public static function lastLoginMethod(): self
    {
        return new self('last_login_method', 'Defina uma senha antes de desvincular o Google.', ErrorKind::Conflict);
    }

    public static function alreadyMember(): self
    {
        return new self('already_member', 'Esta pessoa já faz parte da equipe.', ErrorKind::Conflict);
    }

    public static function invitationPending(): self
    {
        return new self('invitation_pending', 'Já existe um convite pendente para este e-mail.', ErrorKind::Conflict);
    }

    public static function invitationNotFound(): self
    {
        return new self('not_found', 'Convite não encontrado.', ErrorKind::NotFound);
    }

    public static function invitationExpired(): self
    {
        return new self('invitation_expired', 'Este convite expirou. Peça um novo convite.', ErrorKind::Gone);
    }

    public static function invitationNotPending(): self
    {
        return new self('invitation_not_pending', 'Este convite não está mais disponível.', ErrorKind::Gone);
    }

    public static function invitationEmailMismatch(): self
    {
        return new self('invitation_email_mismatch', 'Este convite foi enviado para outro e-mail.', ErrorKind::Forbidden);
    }

    public static function externalIdentityInUse(): self
    {
        return new self('google_account_in_use', 'Esta conta Google já está vinculada a outro usuário.', ErrorKind::Conflict);
    }

    public static function externalIdentityMismatch(): self
    {
        return new self('google_account_in_use', 'Sua conta já está vinculada a outra conta Google.', ErrorKind::Conflict);
    }

    public static function invalidName(): self
    {
        return new self('validation_failed', 'Nome inválido.', ErrorKind::Invalid);
    }
}
