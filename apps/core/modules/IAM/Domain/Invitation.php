<?php

declare(strict_types=1);

namespace Modules\IAM\Domain;

use Modules\IAM\Domain\Event\InvitationAccepted;
use Modules\IAM\Domain\Event\InvitationRevoked;
use Modules\IAM\Domain\Event\InvitationSent;
use Modules\IAM\Domain\Exception\IamException;
use Modules\IAM\Domain\ValueObject\InvitationId;
use Modules\IAM\Domain\ValueObject\InvitationStatus;
use Modules\IAM\Domain\ValueObject\Role;
use Modules\IAM\Domain\ValueObject\UserId;
use Modules\Shared\Domain\AggregateRoot;
use Modules\Shared\Domain\Email;
use Modules\Shared\Domain\Identity;
use Modules\Shared\Domain\StoreId;

/**
 * Convite para entrar na equipe de uma loja. O token em claro nunca é guardado: só o hash.
 */
final class Invitation extends AggregateRoot
{
    public const string TTL = 'P7D';

    private function __construct(
        public readonly InvitationId $id,
        public readonly StoreId $storeId,
        public readonly Email $email,
        public readonly Role $role,
        public readonly UserId $invitedBy,
        public private(set) string $tokenHash,
        public private(set) InvitationStatus $status,
        public private(set) \DateTimeImmutable $expiresAt,
        public readonly \DateTimeImmutable $createdAt,
        public private(set) ?\DateTimeImmutable $acceptedAt = null,
        public private(set) ?UserId $acceptedBy = null,
    ) {
    }

    public static function issue(
        InvitationId $id,
        StoreId $storeId,
        Email $email,
        Role $role,
        UserId $invitedBy,
        string $tokenHash,
        \DateTimeImmutable $now,
    ): self {
        $invitation = new self(
            $id, $storeId, $email, $role, $invitedBy, $tokenHash,
            InvitationStatus::Pending, $now->add(new \DateInterval(self::TTL)), $now,
        );
        $invitation->recordEvent(new InvitationSent($id, $storeId, $email->value, $role, $invitedBy));

        return $invitation;
    }

    public function id(): Identity
    {
        return $this->id;
    }

    public function statusAt(\DateTimeImmutable $now): InvitationStatus
    {
        if (InvitationStatus::Pending === $this->status && $now >= $this->expiresAt) {
            return InvitationStatus::Expired;
        }

        return $this->status;
    }

    public function isPendingAt(\DateTimeImmutable $now): bool
    {
        return InvitationStatus::Pending === $this->statusAt($now);
    }

    /** Novo token e nova validade. Convites aceitos ou revogados não podem ser reenviados. */
    public function resend(UserId $actor, string $newTokenHash, \DateTimeImmutable $now): void
    {
        if (InvitationStatus::Pending !== $this->status) {
            throw IamException::invitationNotPending();
        }
        $this->tokenHash = $newTokenHash;
        $this->expiresAt = $now->add(new \DateInterval(self::TTL));
        $this->recordEvent(new InvitationSent($this->id, $this->storeId, $this->email->value, $this->role, $actor, true));
    }

    public function revoke(UserId $actor, \DateTimeImmutable $now): void
    {
        if (!$this->isPendingAt($now)) {
            throw IamException::invitationNotPending();
        }
        $this->status = InvitationStatus::Revoked;
        $this->recordEvent(new InvitationRevoked($this->id, $this->storeId, $this->email->value, $actor));
    }

    public function accept(UserId $userId, Email $userEmail, \DateTimeImmutable $now): void
    {
        $status = $this->statusAt($now);
        if (InvitationStatus::Expired === $status) {
            throw IamException::invitationExpired();
        }
        if (InvitationStatus::Pending !== $status) {
            throw IamException::invitationNotPending();
        }
        if (!$this->email->equals($userEmail)) {
            throw IamException::invitationEmailMismatch();
        }

        $this->status = InvitationStatus::Accepted;
        $this->acceptedAt = $now;
        $this->acceptedBy = $userId;
        $this->recordEvent(new InvitationAccepted($this->id, $this->storeId, $userId, $this->role));
    }
}
