<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Port;

use Modules\IAM\Domain\ValueObject\Role;
use Modules\Shared\Domain\Email;

interface AccountNotifier
{
    public function sendEmailVerification(Email $to, string $name, string $token): void;

    public function sendPasswordReset(Email $to, string $name, string $token): void;

    public function sendInvitation(Email $to, string $storeName, string $inviterName, Role $role, string $token, \DateTimeImmutable $expiresAt): void;
}
