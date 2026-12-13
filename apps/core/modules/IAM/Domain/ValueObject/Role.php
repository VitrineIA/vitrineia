<?php

declare(strict_types=1);

namespace Modules\IAM\Domain\ValueObject;

enum Role: string
{
    case Owner = 'owner';
    case Manager = 'manager';

    /**
     * @return list<Permission>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::Owner => Permission::cases(),
            self::Manager => [
                Permission::StoreView,
                Permission::StoreUpdate,
                Permission::MemberView,
                Permission::MemberInviteManager,
                Permission::MemberRemoveManager,
                Permission::IntegrationManage,
                Permission::CampaignView,
                Permission::CampaignExecute,
                Permission::AnalysisView,
                Permission::ClubManage,
            ],
        };
    }

    public function can(Permission $permission): bool
    {
        return \in_array($permission, $this->permissions(), true);
    }

    /** Permissão necessária para convidar alguém com este papel. */
    public function invitePermission(): Permission
    {
        return match ($this) {
            self::Owner => Permission::MemberInviteOwner,
            self::Manager => Permission::MemberInviteManager,
        };
    }

    /** Permissão necessária para remover alguém com este papel. */
    public function removePermission(): Permission
    {
        return match ($this) {
            self::Owner => Permission::MemberRemoveOwner,
            self::Manager => Permission::MemberRemoveManager,
        };
    }
}
