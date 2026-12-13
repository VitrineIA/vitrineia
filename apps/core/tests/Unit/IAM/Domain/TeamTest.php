<?php

declare(strict_types=1);

namespace Tests\Unit\IAM\Domain;

use Modules\IAM\Domain\Event\MemberJoined;
use Modules\IAM\Domain\Event\MemberLeft;
use Modules\IAM\Domain\Event\MemberRemoved;
use Modules\IAM\Domain\Event\MemberRoleChanged;
use Modules\IAM\Domain\Exception\IamException;
use Modules\IAM\Domain\Team;
use Modules\IAM\Domain\ValueObject\Role;
use Modules\IAM\Domain\ValueObject\UserId;
use Modules\Shared\Domain\StoreId;
use PHPUnit\Framework\TestCase;

final class TeamTest extends TestCase
{
    private UserId $owner;
    private UserId $manager;
    private UserId $other;
    private \DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->owner = UserId::generate();
        $this->manager = UserId::generate();
        $this->other = UserId::generate();
        $this->now = new \DateTimeImmutable('2026-12-01T12:00:00Z');
    }

    private function team(): Team
    {
        $team = Team::found(StoreId::generate(), $this->owner, $this->now);
        $team->addMember($this->manager, Role::Manager, $this->now);
        $team->pullDomainEvents();

        return $team;
    }

    public function test_founder_becomes_owner(): void
    {
        $team = Team::found(StoreId::generate(), $this->owner, $this->now);

        self::assertSame(Role::Owner, $team->roleOf($this->owner));
        self::assertSame(1, $team->ownerCount());
        $events = $team->pullDomainEvents();
        self::assertInstanceOf(MemberJoined::class, $events[0]);
        self::assertTrue($events[0]->founder);
    }

    public function test_cannot_add_existing_member(): void
    {
        $this->expectExceptionObject(IamException::alreadyMember());
        $this->team()->addMember($this->manager, Role::Owner, $this->now);
    }

    public function test_manager_can_invite_manager_but_not_owner(): void
    {
        $team = $this->team();
        $team->assertCanInvite($this->manager, Role::Manager);

        $this->expectException(IamException::class);
        $team->assertCanInvite($this->manager, Role::Owner);
    }

    public function test_non_member_cannot_invite(): void
    {
        $this->expectException(IamException::class);
        $this->team()->assertCanInvite($this->other, Role::Manager);
    }

    public function test_owner_changes_role(): void
    {
        $team = $this->team();
        $team->changeRole($this->owner, $this->manager, Role::Owner);

        self::assertSame(Role::Owner, $team->roleOf($this->manager));
        self::assertSame(2, $team->ownerCount());
        self::assertInstanceOf(MemberRoleChanged::class, $team->pullDomainEvents()[0]);
    }

    public function test_manager_cannot_change_roles(): void
    {
        $this->expectException(IamException::class);
        $this->team()->changeRole($this->manager, $this->manager, Role::Owner);
    }

    public function test_last_owner_cannot_be_demoted(): void
    {
        try {
            $this->team()->changeRole($this->owner, $this->owner, Role::Manager);
            self::fail('expected last_owner');
        } catch (IamException $exception) {
            self::assertSame('last_owner', $exception->errorCode());
        }
    }

    public function test_owner_can_be_demoted_when_another_owner_exists(): void
    {
        $team = $this->team();
        $team->changeRole($this->owner, $this->manager, Role::Owner);
        $team->changeRole($this->manager, $this->owner, Role::Manager);

        self::assertSame(Role::Manager, $team->roleOf($this->owner));
    }

    public function test_manager_removes_manager_but_not_owner(): void
    {
        $team = $this->team();
        $team->addMember($this->other, Role::Manager, $this->now);
        $team->removeMember($this->manager, $this->other);
        self::assertFalse($team->isMember($this->other));
        self::assertInstanceOf(MemberRemoved::class, $team->pullDomainEvents()[1]);

        $this->expectException(IamException::class);
        $team->removeMember($this->manager, $this->owner);
    }

    public function test_last_owner_cannot_leave_or_be_removed(): void
    {
        $team = $this->team();
        try {
            $team->leave($this->owner);
            self::fail('expected last_owner');
        } catch (IamException $exception) {
            self::assertSame('last_owner', $exception->errorCode());
        }

        $this->expectExceptionObject(IamException::lastOwner());
        $team->removeMember($this->owner, $this->owner);
    }

    public function test_manager_can_leave(): void
    {
        $team = $this->team();
        $team->leave($this->manager);

        self::assertFalse($team->isMember($this->manager));
        self::assertInstanceOf(MemberLeft::class, $team->pullDomainEvents()[0]);
    }
}
