<?php

declare(strict_types=1);

namespace Tests\Unit\IAM\Domain;

use Modules\IAM\Domain\Event\EmailVerified;
use Modules\IAM\Domain\Exception\IamException;
use Modules\IAM\Domain\User;
use Modules\IAM\Domain\ValueObject\ExternalIdentity;
use Modules\IAM\Domain\ValueObject\HashedPassword;
use Modules\IAM\Domain\ValueObject\UserId;
use Modules\Shared\Domain\Email;
use PHPUnit\Framework\TestCase;

final class UserTest extends TestCase
{
    private \DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->now = new \DateTimeImmutable('2026-12-01T12:00:00Z');
    }

    public function test_registers_unverified_with_normalized_name(): void
    {
        $user = User::register(UserId::generate(), new Email('a@b.com'), '  Ana   Maria ', new HashedPassword('x'), $this->now);

        self::assertSame('Ana Maria', $user->name);
        self::assertFalse($user->isEmailVerified());
        self::assertTrue($user->hasPassword());
    }

    public function test_rejects_invalid_name(): void
    {
        $this->expectException(IamException::class);
        User::register(UserId::generate(), new Email('a@b.com'), 'A', new HashedPassword('x'), $this->now);
    }

    public function test_verify_email_is_idempotent(): void
    {
        $user = User::register(UserId::generate(), new Email('a@b.com'), 'Ana', new HashedPassword('x'), $this->now);
        $user->pullDomainEvents();
        $user->verifyEmail($this->now);
        $user->verifyEmail($this->now);

        $events = $user->pullDomainEvents();
        self::assertCount(1, $events);
        self::assertInstanceOf(EmailVerified::class, $events[0]);
    }

    public function test_google_user_is_verified_and_has_no_password(): void
    {
        $user = User::registerWithExternalIdentity(UserId::generate(), new Email('a@gmail.com'), 'Ana', ExternalIdentity::GOOGLE, 'sub-1', $this->now);

        self::assertTrue($user->isEmailVerified());
        self::assertFalse($user->hasPassword());
        self::assertNotNull($user->externalIdentity(ExternalIdentity::GOOGLE));
    }

    public function test_cannot_unlink_last_login_method(): void
    {
        $user = User::registerWithExternalIdentity(UserId::generate(), new Email('a@gmail.com'), 'Ana', ExternalIdentity::GOOGLE, 'sub-1', $this->now);

        $this->expectExceptionObject(IamException::lastLoginMethod());
        $user->unlinkExternalIdentity(ExternalIdentity::GOOGLE, $this->now);
    }

    public function test_can_unlink_google_after_setting_password(): void
    {
        $user = User::registerWithExternalIdentity(UserId::generate(), new Email('a@gmail.com'), 'Ana', ExternalIdentity::GOOGLE, 'sub-1', $this->now);
        $user->changePassword(new HashedPassword('hash'), $this->now);
        $user->unlinkExternalIdentity(ExternalIdentity::GOOGLE, $this->now);

        self::assertNull($user->externalIdentity(ExternalIdentity::GOOGLE));
    }

    public function test_cannot_link_a_different_google_account(): void
    {
        $user = User::registerWithExternalIdentity(UserId::generate(), new Email('a@gmail.com'), 'Ana', ExternalIdentity::GOOGLE, 'sub-1', $this->now);

        $this->expectException(IamException::class);
        $user->linkExternalIdentity(ExternalIdentity::GOOGLE, 'sub-2', $this->now);
    }

    public function test_google_claim_discards_unproven_password(): void
    {
        $user = User::register(UserId::generate(), new Email('vitima@gmail.com'), 'Atacante', new HashedPassword('x'), $this->now);

        self::assertTrue($user->claimViaVerifiedExternalIdentity(ExternalIdentity::GOOGLE, 'sub-1', $this->now));
        self::assertFalse($user->hasPassword());
        self::assertTrue($user->isEmailVerified());
    }

    public function test_google_claim_keeps_verified_password(): void
    {
        $user = User::register(UserId::generate(), new Email('a@gmail.com'), 'Ana', new HashedPassword('x'), $this->now, true);

        self::assertFalse($user->claimViaVerifiedExternalIdentity(ExternalIdentity::GOOGLE, 'sub-1', $this->now));
        self::assertTrue($user->hasPassword());
    }
}
