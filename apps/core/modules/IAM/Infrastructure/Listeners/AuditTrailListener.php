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
    public function onRegistered(UserRegistered $event): void
    {
        $this->audit->record('auth.registered', null, $event->userId, $event->userId->value, ['provider' => $event->provider ?? 'password']);
    }

    #[AsEventListener]
    public function onLogin(UserLoggedIn $event): void
    {
        $this->audit->record('auth.login_succeeded', null, $event->userId, $event->userId->value, ['method' => $event->method]);
    }

    #[AsEventListener]
    public function onLoginFailed(LoginFailed $event): void
    {
        $this->audit->record('auth.login_failed', null, $event->userId, $event->userId?->value, ['email' => $event->email]);
    }

    #[AsEventListener]
    public function onEmailVerified(EmailVerified $event): void
    {
        $this->audit->record('auth.email_verified', null, $event->userId, $event->userId->value);
    }

    #[AsEventListener]
    public function onPasswordChanged(PasswordChanged $event): void
    {
        $this->audit->record($event->viaReset ? 'auth.password_reset' : 'auth.password_changed', null, $event->userId, $event->userId->value);
    }

    #[AsEventListener]
    public function onLinked(ExternalIdentityLinked $event): void
    {
        $this->audit->record("auth.{$event->provider}_linked", null, $event->userId, $event->userId->value);
    }

    #[AsEventListener]
    public function onUnlinked(ExternalIdentityUnlinked $event): void
    {
        $this->audit->record("auth.{$event->provider}_unlinked", null, $event->userId, $event->userId->value);
    }

    #[AsEventListener]
    public function onMemberJoined(MemberJoined $event): void
    {
        if (!$event->founder) {
            return; // entrada por convite já é registrada em member.invitation_accepted
        }
        $this->audit->record('store.created', $event->storeId, $event->userId, $event->storeId->value, ['role' => $event->role->value]);
    }

    #[AsEventListener]
    public function onInvitationSent(InvitationSent $event): void
    {
        $this->audit->record($event->resent ? 'member.invitation_resent' : 'member.invited', $event->storeId, $event->invitedBy, $event->invitationId->value, [
            'email' => $event->email,
            'role' => $event->role->value,
        ]);
    }

    #[AsEventListener]
    public function onInvitationRevoked(InvitationRevoked $event): void
    {
        $this->audit->record('member.invitation_revoked', $event->storeId, $event->revokedBy, $event->invitationId->value, ['email' => $event->email]);
    }

    #[AsEventListener]
    public function onInvitationAccepted(InvitationAccepted $event): void
    {
        $this->audit->record('member.invitation_accepted', $event->storeId, $event->userId, $event->userId->value, ['role' => $event->role->value]);
    }

    #[AsEventListener]
    public function onRoleChanged(MemberRoleChanged $event): void
    {
        $this->audit->record('member.role_changed', $event->storeId, $event->actorId, $event->userId->value, [
            'from' => $event->from->value,
            'to' => $event->to->value,
        ]);
    }

    #[AsEventListener]
    public function onRemoved(MemberRemoved $event): void
    {
        $this->audit->record('member.removed', $event->storeId, $event->actorId, $event->userId->value, ['role' => $event->role->value]);
    }

    #[AsEventListener]
    public function onLeft(MemberLeft $event): void
    {
        $this->audit->record('member.left', $event->storeId, $event->userId, $event->userId->value, ['role' => $event->role->value]);
    }
}
