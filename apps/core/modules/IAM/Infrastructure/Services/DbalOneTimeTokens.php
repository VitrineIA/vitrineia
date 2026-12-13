<?php

declare(strict_types=1);

namespace Modules\IAM\Infrastructure\Services;

use Doctrine\DBAL\Connection;
use Modules\IAM\Application\Port\OneTimeTokens;
use Modules\IAM\Application\Support\SecretToken;
use Modules\IAM\Domain\ValueObject\UserId;
use Modules\Shared\Domain\Clock;
use Modules\Shared\Infrastructure\Persistence\Dates;

final readonly class DbalOneTimeTokens implements OneTimeTokens
{
    public function __construct(private Connection $connection, private Clock $clock)
    {
    }

    public function issue(UserId $userId, string $purpose, \DateInterval $timeToLive): string
    {
        $now = $this->clock->now();
        $this->connection->executeStatement(
            'UPDATE iam_one_time_tokens SET used_at = :now WHERE user_uuid = :user AND purpose = :purpose AND used_at IS NULL',
            ['now' => Dates::toDatabase($now), 'user' => $userId->value, 'purpose' => $purpose],
        );

        $token = SecretToken::generate();
        $this->connection->insert('iam_one_time_tokens', [
            'user_uuid' => $userId->value,
            'purpose' => $purpose,
            'token_hash' => SecretToken::hash($token),
            'expires_at' => Dates::toDatabase($now->add($timeToLive)),
            'created_at' => Dates::toDatabase($now),
        ]);

        return $token;
    }

    public function consume(string $purpose, string $plainToken): ?UserId
    {
        if ('' === $plainToken) {
            return null;
        }
        $user = $this->connection->fetchOne(
            'UPDATE iam_one_time_tokens SET used_at = :now
             WHERE token_hash = :hash AND purpose = :purpose AND used_at IS NULL AND expires_at > :now
             RETURNING user_uuid',
            ['now' => Dates::toDatabase($this->clock->now()), 'hash' => SecretToken::hash($plainToken), 'purpose' => $purpose],
        );

        return \is_string($user) ? UserId::fromString($user) : null;
    }
}
