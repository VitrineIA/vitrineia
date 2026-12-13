<?php

declare(strict_types=1);

namespace Modules\IAM\Domain;

use Modules\IAM\Domain\Event\EmailVerified;
use Modules\IAM\Domain\Event\ExternalIdentityLinked;
use Modules\IAM\Domain\Event\ExternalIdentityUnlinked;
use Modules\IAM\Domain\Event\PasswordChanged;
use Modules\IAM\Domain\Event\UserRegistered;
use Modules\IAM\Domain\Exception\IamException;
use Modules\IAM\Domain\ValueObject\ExternalIdentity;
use Modules\IAM\Domain\ValueObject\HashedPassword;
use Modules\IAM\Domain\ValueObject\UserId;
use Modules\Shared\Domain\AggregateRoot;
use Modules\Shared\Domain\Email;
use Modules\Shared\Domain\Identity;

/**
 * Identidade global de uma pessoa da equipe de uma ou mais lojas.
 * Invariante: sempre tem ao menos um método de login (senha ou identidade externa).
 */
final class User extends AggregateRoot
{
    /**
     * @param array<string, ExternalIdentity> $externalIdentities indexadas por provider
     */
    private function __construct(
        public readonly UserId $id,
        public private(set) Email $email,
        public private(set) string $name,
        public private(set) ?HashedPassword $password,
        public private(set) ?\DateTimeImmutable $emailVerifiedAt,
        public private(set) array $externalIdentities,
        public readonly \DateTimeImmutable $createdAt,
        public private(set) \DateTimeImmutable $updatedAt,
    ) {
    }

    public static function register(
        UserId $id,
        Email $email,
        string $name,
        HashedPassword $password,
        \DateTimeImmutable $now,
        bool $emailAlreadyVerified = false,
    ): self {
        $user = new self($id, $email, self::normalizeName($name), $password, $emailAlreadyVerified ? $now : null, [], $now, $now);
        $user->recordEvent(new UserRegistered($id, $email->value, $user->name, null, $emailAlreadyVerified));

        return $user;
    }

    /**
     * Cadastro via provedor externo que já verificou o e-mail (ex.: Google com `email_verified`).
     */
    public static function registerWithExternalIdentity(
        UserId $id,
        Email $email,
        string $name,
        string $provider,
        string $subject,
        \DateTimeImmutable $now,
    ): self {
        $identity = new ExternalIdentity($id, $provider, $subject, $now);
        $user = new self($id, $email, self::normalizeName($name), null, $now, [$provider => $identity], $now, $now);
        $user->recordEvent(new UserRegistered($id, $email->value, $user->name, $provider, true));
        $user->recordEvent(new ExternalIdentityLinked($id, $provider));

        return $user;
    }

    public function id(): Identity
    {
        return $this->id;
    }

    public function isEmailVerified(): bool
    {
        return null !== $this->emailVerifiedAt;
    }

    public function hasPassword(): bool
    {
        return null !== $this->password;
    }

    public function externalIdentity(string $provider): ?ExternalIdentity
    {
        return $this->externalIdentities[$provider] ?? null;
    }

    public function verifyEmail(\DateTimeImmutable $now): void
    {
        if ($this->isEmailVerified()) {
            return;
        }
        $this->emailVerifiedAt = $now;
        $this->updatedAt = $now;
        $this->recordEvent(new EmailVerified($this->id));
    }

    /**
     * Um provedor externo comprovou a posse de um e-mail que nunca foi verificado aqui.
     * Quem cadastrou a senha não provou ser dono do e-mail: a senha é descartada
     * (evita sequestro de conta por pré-cadastro com o e-mail de outra pessoa).
     *
     * @return bool true se uma senha não comprovada foi descartada
     */
    public function claimViaVerifiedExternalIdentity(string $provider, string $subject, \DateTimeImmutable $now): bool
    {
        $discarded = false;
        if (!$this->isEmailVerified() && null !== $this->password) {
            $this->password = null;
            $discarded = true;
        }
        $this->linkExternalIdentity($provider, $subject, $now);
        $this->verifyEmail($now);

        return $discarded;
    }

    public function changePassword(HashedPassword $password, \DateTimeImmutable $now, bool $viaReset = false): void
    {
        $this->password = $password;
        $this->updatedAt = $now;
        $this->recordEvent(new PasswordChanged($this->id, $viaReset));
    }

    /**
     * Vincula um provedor externo. O provedor só pode vincular quando confirmou o mesmo e-mail,
     * o que também comprova a posse do e-mail.
     */
    public function linkExternalIdentity(string $provider, string $subject, \DateTimeImmutable $now): void
    {
        $current = $this->externalIdentities[$provider] ?? null;
        if (null !== $current) {
            if ($current->subject !== $subject) {
                throw IamException::externalIdentityMismatch();
            }

            return;
        }

        $this->externalIdentities[$provider] = new ExternalIdentity($this->id, $provider, $subject, $now);
        $this->updatedAt = $now;
        $this->recordEvent(new ExternalIdentityLinked($this->id, $provider));
    }

    public function unlinkExternalIdentity(string $provider, \DateTimeImmutable $now): void
    {
        if (!isset($this->externalIdentities[$provider])) {
            return;
        }
        if (!$this->hasPassword() && 1 === \count($this->externalIdentities)) {
            throw IamException::lastLoginMethod();
        }

        unset($this->externalIdentities[$provider]);
        $this->updatedAt = $now;
        $this->recordEvent(new ExternalIdentityUnlinked($this->id, $provider));
    }

    private static function normalizeName(string $name): string
    {
        $name = trim(preg_replace('/\s+/u', ' ', $name) ?? '');
        $length = mb_strlen($name);
        if ($length < 2 || $length > 120) {
            throw IamException::invalidName();
        }

        return $name;
    }
}
