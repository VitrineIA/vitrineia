<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Port;

use Modules\IAM\Domain\ValueObject\UserId;

final readonly class IssuedSession
{
    public function __construct(
        public UserId $userId,
        public string $accessToken,
        public int $expiresIn,
        public string $refreshToken,
        public \DateTimeImmutable $refreshExpiresAt,
    ) {
    }
}
