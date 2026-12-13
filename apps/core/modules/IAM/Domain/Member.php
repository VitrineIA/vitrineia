<?php

declare(strict_types=1);

namespace Modules\IAM\Domain;

use Modules\IAM\Domain\ValueObject\Role;
use Modules\IAM\Domain\ValueObject\UserId;
use Modules\Shared\Domain\StoreId;

/**
 * Entidade do agregado Team: o vínculo de um usuário com a loja e o papel dele.
 */
final class Member
{
    public function __construct(
        public readonly StoreId $storeId,
        public readonly UserId $userId,
        public private(set) Role $role,
        public readonly \DateTimeImmutable $joinedAt,
    ) {
    }

    public function changeRole(Role $role): void
    {
        $this->role = $role;
    }
}
