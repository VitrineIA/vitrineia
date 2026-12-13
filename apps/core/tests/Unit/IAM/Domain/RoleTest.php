<?php

declare(strict_types=1);

namespace Tests\Unit\IAM\Domain;

use Modules\IAM\Domain\ValueObject\Permission;
use Modules\IAM\Domain\ValueObject\Role;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RoleTest extends TestCase
{
    public function test_owner_has_every_permission(): void
    {
        foreach (Permission::cases() as $permission) {
            self::assertTrue(Role::Owner->can($permission), $permission->value);
        }
    }

    /** @return iterable<string, array{Permission, bool}> */
    public static function managerMatrix(): iterable
    {
        $allowed = [
            Permission::StoreView, Permission::StoreUpdate, Permission::MemberView, Permission::MemberInviteManager,
            Permission::MemberRemoveManager, Permission::IntegrationManage, Permission::CampaignView,
            Permission::CampaignExecute, Permission::AnalysisView, Permission::ClubManage,
        ];
        foreach (Permission::cases() as $permission) {
            yield $permission->value => [$permission, \in_array($permission, $allowed, true)];
        }
    }

    #[DataProvider('managerMatrix')]
    public function test_manager_permission_matrix(Permission $permission, bool $expected): void
    {
        self::assertSame($expected, Role::Manager->can($permission));
    }

    public function test_invite_and_remove_permissions_depend_on_target_role(): void
    {
        self::assertSame(Permission::MemberInviteOwner, Role::Owner->invitePermission());
        self::assertSame(Permission::MemberInviteManager, Role::Manager->invitePermission());
        self::assertSame(Permission::MemberRemoveOwner, Role::Owner->removePermission());
        self::assertSame(Permission::MemberRemoveManager, Role::Manager->removePermission());
    }
}
