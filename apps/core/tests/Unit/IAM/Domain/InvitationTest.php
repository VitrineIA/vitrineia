<?php

declare(strict_types=1);

namespace Tests\Unit\IAM\Domain;

use Modules\IAM\Domain\Exception\IamException;
use Modules\IAM\Domain\Invitation;
use Modules\IAM\Domain\ValueObject\InvitationId;
use Modules\IAM\Domain\ValueObject\InvitationStatus;
use Modules\IAM\Domain\ValueObject\Role;
use Modules\IAM\Domain\ValueObject\UserId;
use Modules\Shared\Domain\Email;
use Modules\Shared\Domain\StoreId;
use PHPUnit\Framework\TestCase;

final class InvitationTest extends TestCase
{
    private \DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->now = new \DateTimeImmutable('2026-12-01T12:00:00Z');
    }

    private function invitation(): Invitation
    {
        return Invitation::issue(InvitationId::generate(), StoreId::generate(), new Email('Convidado@Loja.com'), Role::Manager, UserId::generate(), 'hash', $this->now);
    }

    public function test_expires_after_seven_days(): void
    {
        $invitation = $this->invitation();

        self::assertTrue($invitation->isPendingAt($this->now->modify('+6 days')));
        self::assertSame(InvitationStatus::Expired, $invitation->statusAt($this->now->modify('+7 days')));
    }

    public function test_accept_requires_matching_email_case_insensitive(): void
    {
        $invitation = $this->invitation();
        $invitation->accept(UserId::generate(), new Email('convidado@loja.com'), $this->now);

        self::assertSame(InvitationStatus::Accepted, $invitation->statusAt($this->now));
    }

    public function test_accept_rejects_other_email(): void
    {
        $this->expectExceptionObject(IamException::invitationEmailMismatch());
        $this->invitation()->accept(UserId::generate(), new Email('outra@loja.com'), $this->now);
    }

    public function test_cannot_accept_expired(): void
    {
        $this->expectExceptionObject(IamException::invitationExpired());
        $this->invitation()->accept(UserId::generate(), new Email('convidado@loja.com'), $this->now->modify('+8 days'));
    }

    public function test_cannot_accept_twice_or_after_revoke(): void
    {
        $invitation = $this->invitation();
        $invitation->revoke(UserId::generate(), $this->now);

        $this->expectExceptionObject(IamException::invitationNotPending());
        $invitation->accept(UserId::generate(), new Email('convidado@loja.com'), $this->now);
    }

    public function test_resend_renews_token_and_expiry(): void
    {
        $invitation = $this->invitation();
        $later = $this->now->modify('+6 days');
        $invitation->resend(UserId::generate(), 'new-hash', $later);

        self::assertSame('new-hash', $invitation->tokenHash);
        self::assertTrue($invitation->isPendingAt($later->modify('+6 days')));
    }
}
