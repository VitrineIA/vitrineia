<?php

declare(strict_types=1);

namespace Modules\IAM\Application\View;

use Modules\IAM\Domain\Invitation;

final readonly class InvitationView
{
    public function __construct(
        public string $id,
        public string $email,
        public string $role,
        public string $status,
        public string $invitedBy,
        public \DateTimeImmutable $expiresAt,
        public \DateTimeImmutable $createdAt,
    ) {
    }

    public static function from(Invitation $invitation, \DateTimeImmutable $now): self
    {
        return new self(
            $invitation->id->value,
            $invitation->email->value,
            $invitation->role->value,
            $invitation->statusAt($now)->value,
            $invitation->invitedBy->value,
            $invitation->expiresAt,
            $invitation->createdAt,
        );
    }
}
