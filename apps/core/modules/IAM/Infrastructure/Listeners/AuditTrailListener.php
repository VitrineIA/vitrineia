<?php

declare(strict_types=1);

namespace Modules\IAM\Infrastructure\Listeners;

use Modules\IAM\Application\Port\AuditLog;
use Modules\IAM\Domain\Event\EmailVerified;
use Modules\IAM\Domain\Event\ExternalIdentityLinked;
use Modules\IAM\Domain\Event\ExternalIdentityUnlinked;
use Modules\IAM\Domain\Event\InvitationAccepted;
use Modules\IAM\Domain\Event\InvitationRevoked;
use Modules\IAM\Domain\Event\InvitationSent;
use Modules\IAM\Domain\Event\LoginFailed;
use Modules\IAM\Domain\Event\MemberJoined;
use Modules\IAM\Domain\Event\MemberLeft;
use Modules\IAM\Domain\Event\MemberRemoved;
use Modules\IAM\Domain\Event\MemberRoleChanged;
use Modules\IAM\Domain\Event\PasswordChanged;
use Modules\IAM\Domain\Event\UserLoggedIn;
use Modules\IAM\Domain\Event\UserRegistered;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

/**
 * Trilha de auditoria de segurança (spec #15). Eventos de loja carregam o storeId e aparecem para o Owner.
 */
final readonly class AuditTrailListener
{
    public function __construct(private AuditLog $audit)
    {
    }

    #[AsEventListener]
    public function onRegistered(UserRegistered $e): void
    {
        $this->audit->record('auth.registered', null, $e->userId, $e->userId->value, ['provider' => $e->provider ?? 'password']);
    }

    #[AsEventListener]
    public function onLogin(UserLoggedIn $e): void
    {
        $this->audit->record('auth.login_succeeded', null, $e->userId, $e->userId->value, ['method' => $e->method]);
    }

    #[AsEventListener]
    public function onLoginFailed(LoginFailed $e): void
    {
        $this->audit->record('auth.login_failed', null, $e->userId, $e->userId?->value, ['email' => $e->email]);
    }

    #[AsEventListener]
    public function onEmailVerified(EmailVerified $e): void
    {
        $this->audit->record('auth.email_verified', null, $e->userId, $e->userId->value);
    }

    #[AsEventListener]
    public function onPasswordChanged(PasswordChanged $e): void
    {
        $this->audit->record($e->viaReset ? 'auth.password_reset' : 'auth.password_changed', null, $e->userId, $e->userId->value);
    }

    #[AsEventListener]
    public function onLinked(ExternalIdentityLinked $e): void
    {
        $this->audit->record("auth.{$e->provider}_linked", null, $e->userId, $e->userId->value);
    }

    #[AsEventListener]
    public function onUnlinked(ExternalIdentityUnlinked $e): void
    {
        $this->audit->record("auth.{$e->provider}_unlinked", null, $e->userId, $e->userId->value);
    }

    #[AsEventListener]
    public function onMemberJoined(MemberJoined $e): void
    {
        if (!$e->founder) {
            return; // entrada por convite já é registrada em member.invitation_accepted
        }
        $this->audit->record('store.created', $e->storeId, $e->userId, $e->storeId->value, ['role' => $e->role->value]);
    }

    #[AsEventListener]
    public function onInvitationSent(InvitationSent $e): void
    {
        $this->audit->record($e->resent ? 'member.invitation_resent' : 'member.invited', $e->storeId, $e->invitedBy, $e->invitationId->value, [
            'email' => $e->email,
            'role' => $e->role->value,
        ]);
    }

    #[AsEventListener]
    public function onInvitationRevoked(InvitationRevoked $e): void
    {
        $this->audit->record('member.invitation_revoked', $e->storeId, $e->revokedBy, $e->invitationId->value, ['email' => $e->email]);
    }

    #[AsEventListener]
    public function onInvitationAccepted(InvitationAccepted $e): void
    {
        $this->audit->record('member.invitation_accepted', $e->storeId, $e->userId, $e->userId->value, ['role' => $e->role->value]);
    }

    #[AsEventListener]
    public function onRoleChanged(MemberRoleChanged $e): void
    {
        $this->audit->record('member.role_changed', $e->storeId, $e->actorId, $e->userId->value, [
            'from' => $e->from->value,
            'to' => $e->to->value,
        ]);
    }

    #[AsEventListener]
    public function onRemoved(MemberRemoved $e): void
    {
        $this->audit->record('member.removed', $e->storeId, $e->actorId, $e->userId->value, ['role' => $e->role->value]);
    }

    #[AsEventListener]
    public function onLeft(MemberLeft $e): void
    {
        $this->audit->record('member.left', $e->storeId, $e->userId, $e->userId->value, ['role' => $e->role->value]);
    }
}
