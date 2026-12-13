<?php

declare(strict_types=1);

namespace Modules\IAM\Infrastructure\Services;

use Doctrine\DBAL\Connection;
use Modules\IAM\Application\Port\OAuthPending;
use Modules\IAM\Application\Port\OAuthStart;
use Modules\IAM\Application\Port\OAuthStateStore;
use Modules\IAM\Application\Support\SecretToken;
use Modules\IAM\Domain\ValueObject\UserId;
use Modules\Shared\Domain\Clock;
use Modules\Shared\Infrastructure\Persistence\Dates;

final readonly class DbalOAuthStateStore implements OAuthStateStore
{
    private const string TTL = 'PT10M';

    public function __construct(private Connection $connection, private Clock $clock)
    {
    }

    public function start(string $provider, string $intent, ?UserId $userId, ?string $invitationToken, ?string $redirectTo): OAuthStart
    {
        $state = SecretToken::generate();
        $nonce = SecretToken::generate();
        $verifier = SecretToken::generate().SecretToken::generate(); // 86 chars, dentro de 43..128 (RFC 7636)
        $now = $this->clock->now();

        $this->connection->insert('iam_oauth_states', [
            'state_hash' => SecretToken::hash($state),
            'provider' => $provider,
            'intent' => $intent,
            'user_uuid' => $userId?->value,
            'invitation_token' => $invitationToken,
            'redirect_to' => $redirectTo,
            'code_verifier' => $verifier,
            'nonce' => $nonce,
            'expires_at' => Dates::toDatabase($now->add(new \DateInterval(self::TTL))),
            'created_at' => Dates::toDatabase($now),
        ]);

        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');

        return new OAuthStart($state, $nonce, $challenge);
    }

    public function consume(string $provider, string $state): ?OAuthPending
    {
        if ('' === $state) {
            return null;
        }
        $row = $this->connection->fetchAssociative(
            'UPDATE iam_oauth_states SET used_at = :now
             WHERE state_hash = :h AND provider = :p AND used_at IS NULL AND expires_at > :now
             RETURNING intent, user_uuid, invitation_token, redirect_to, code_verifier, nonce',
            ['now' => Dates::toDatabase($this->clock->now()), 'h' => SecretToken::hash($state), 'p' => $provider],
        );
        if (false === $row) {
            return null;
        }

        return new OAuthPending(
            (string) $row['intent'],
            null !== $row['user_uuid'] ? UserId::fromString((string) $row['user_uuid']) : null,
            null !== $row['invitation_token'] ? (string) $row['invitation_token'] : null,
            null !== $row['redirect_to'] ? (string) $row['redirect_to'] : null,
            (string) $row['code_verifier'],
            (string) $row['nonce'],
        );
    }
}
