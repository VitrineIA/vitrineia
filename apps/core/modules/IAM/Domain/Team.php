<?php

declare(strict_types=1);

namespace Modules\IAM\Domain;

use Modules\IAM\Domain\Event\MemberJoined;
use Modules\IAM\Domain\Event\MemberLeft;
use Modules\IAM\Domain\Event\MemberRemoved;
use Modules\IAM\Domain\Event\MemberRoleChanged;
use Modules\IAM\Domain\Exception\IamException;
use Modules\IAM\Domain\ValueObject\Permission;
use Modules\IAM\Domain\ValueObject\Role;
use Modules\IAM\Domain\ValueObject\UserId;
use Modules\Shared\Domain\AggregateRoot;
use Modules\Shared\Domain\Identity;
use Modules\Shared\Domain\StoreId;

/**
 * Equipe de uma loja. Invariantes:
 * - toda loja tem pelo menos um Owner;
 * - ações sobre membros respeitam as permissões do papel de quem age.
 */
final class Team extends AggregateRoot
{
    /**
     * @param array<string, Member> $members indexados pelo UUID do usuário
     */
    private function __construct(
        public readonly StoreId $storeId,
        private array $members,
    ) {
    }

    public static function found(StoreId $storeId, UserId $owner, \DateTimeImmutable $now): self
    {
        $team = new self($storeId, [$owner->value => new Member($storeId, $owner, Role::Owner, $now)]);
        $team->recordEvent(new MemberJoined($storeId, $owner, Role::Owner, true));

        return $team;
    }

    public function id(): Identity
    {
        return $this->storeId;
    }

    /** @return list<Member> */
    public function members(): array
    {
        return array_values($this->members);
    }

    public function member(UserId $userId): ?Member
    {
        return $this->members[$userId->value] ?? null;
    }

    public function roleOf(UserId $userId): ?Role
    {
        return $this->member($userId)?->role;
    }

    public function isMember(UserId $userId): bool
    {
        return isset($this->members[$userId->value]);
    }

    public function can(UserId $actor, Permission $permission): bool
    {
        return $this->roleOf($actor)?->can($permission) ?? false;
    }

    /**
     * Garante que `actor` pode convidar alguém para `role` (Manager só convida Manager).
     */
    public function assertCanInvite(UserId $actor, Role $role): void
    {
        $this->assertPermission($actor, $role->invitePermission());
    }

    public function addMember(UserId $userId, Role $role, \DateTimeImmutable $now): void
    {
        if ($this->isMember($userId)) {
            throw IamException::alreadyMember();
        }

        $this->members[$userId->value] = new Member($this->storeId, $userId, $role, $now);
        $this->recordEvent(new MemberJoined($this->storeId, $userId, $role, false));
    }

    public function changeRole(UserId $actor, UserId $target, Role $role): void
    {
        $this->assertPermission($actor, Permission::MemberRoleChange);
        $member = $this->member($target) ?? throw IamException::memberNotFound();

        $from = $member->role;
        if ($from === $role) {
            return;
        }
        if (Role::Owner === $from && 1 === $this->ownerCount()) {
            throw IamException::lastOwner();
        }

        $member->changeRole($role);
        $this->recordEvent(new MemberRoleChanged($this->storeId, $actor, $target, $from, $role));
    }

    public function removeMember(UserId $actor, UserId $target): void
    {
        $member = $this->member($target) ?? throw IamException::memberNotFound();
        $this->assertPermission($actor, $member->role->removePermission());

        if (Role::Owner === $member->role && 1 === $this->ownerCount()) {
            throw IamException::lastOwner();
        }

        unset($this->members[$target->value]);
        $this->recordEvent(new MemberRemoved($this->storeId, $actor, $target, $member->role));
    }

    public function leave(UserId $userId): void
    {
        $member = $this->member($userId) ?? throw IamException::notAMember();
        if (Role::Owner === $member->role && 1 === $this->ownerCount()) {
            throw IamException::lastOwner();
        }

        unset($this->members[$userId->value]);
        $this->recordEvent(new MemberLeft($this->storeId, $userId, $member->role));
    }

    public function ownerCount(): int
    {
        return \count(array_filter($this->members, static fn (Member $member) => Role::Owner === $member->role));
    }

    private function assertPermission(UserId $actor, Permission $permission): void
    {
        $role = $this->roleOf($actor) ?? throw IamException::notAMember();
        if (!$role->can($permission)) {
            throw IamException::forbidden();
        }
    }
}
