<?php

declare(strict_types=1);

namespace Modules\IAM\Application\View;

use Modules\IAM\Domain\ValueObject\Permission;
use Modules\IAM\Domain\ValueObject\Role;

final readonly class MembershipView
{
    /**
     * @param list<string> $permissions
     */
    public function __construct(
        public string $storeId,
        public string $storeName,
        public string $storeSlug,
        public string $role,
        public array $permissions,
    ) {
    }

    public static function of(string $storeId, string $storeName, string $storeSlug, Role $role): self
    {
        return new self(
            $storeId,
            $storeName,
            $storeSlug,
            $role->value,
            array_map(static fn (Permission $permission) => $permission->value, $role->permissions()),
        );
    }
}
