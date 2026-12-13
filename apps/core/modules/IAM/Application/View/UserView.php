<?php

declare(strict_types=1);

namespace Modules\IAM\Application\View;

use Modules\IAM\Domain\User;
use Modules\IAM\Domain\ValueObject\ExternalIdentity;

final readonly class UserView
{
    public function __construct(
        public string $id,
        public string $name,
        public string $email,
        public bool $emailVerified,
        public bool $hasPassword,
        public bool $googleLinked,
        public \DateTimeImmutable $createdAt,
    ) {
    }

    public static function from(User $user): self
    {
        return new self(
            $user->id->value,
            $user->name,
            $user->email->value,
            $user->isEmailVerified(),
            $user->hasPassword(),
            null !== $user->externalIdentity(ExternalIdentity::GOOGLE),
            $user->createdAt,
        );
    }
}
