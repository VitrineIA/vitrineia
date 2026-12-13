<?php

declare(strict_types=1);

namespace Modules\IAM\Infrastructure\Services;

use Doctrine\DBAL\Connection;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Modules\IAM\Application\Port\IssuedSession;
use Modules\IAM\Application\Port\SessionTokens;
use Modules\IAM\Application\Support\SecretToken;
use Modules\IAM\Domain\ValueObject\UserId;
use Modules\Shared\Application\RequestContext;
use Modules\Shared\Domain\Clock;
use Modules\Shared\Infrastructure\Persistence\Dates;
use Ramsey\Uuid\Uuid;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Access token: JWT HS256 de 15 minutos. Refresh token: opaco, rotativo, família revogada em caso de reuso.
 */
final readonly class JwtSessionTokens implements SessionTokens
{
    public const int ACCESS_TTL = 900;
    public const string REFRESH_TTL = 'P30D';
    private const string ISSUER = 'vitrineia-core';

    public function __construct(
        private Connection $db,
        private Clock $clock,
        private RequestContext $request,
        #[Autowire('%env(JWT_SECRET)%')] private string $secret,
    ) {
        if (\strlen($secret) < 32) {
            throw new \LogicException('JWT_SECRET must have at least 32 characters.');
        }
    }

    public function issue(UserId $userId): IssuedSession
    {
        return $this->issueInFamily($userId, Uuid::uuid7()->toString());
    }

    public function rotate(string $refreshToken): ?IssuedSession
    {
        if ('' === $refreshToken) {
            return null;
        }
        $row = $this->db->fetchAssociative(
            'SELECT uuid, family_uuid, user_uuid, expires_at, rotated_at, revoked_at FROM iam_refresh_tokens WHERE token_hash = :h FOR UPDATE',
            ['h' => SecretToken::hash($refreshToken)],
        );
        if (false === $row || null !== $row['revoked_at']) {
            return null;
        }

        $now = $this->clock->now();
        if (null !== $row['rotated_at']) {
            // Reuso de um token já trocado: possível roubo. Revoga a família inteira.
            $this->db->executeStatement(
                'UPDATE iam_refresh_tokens SET revoked_at = :now WHERE family_uuid = :f AND revoked_at IS NULL',
                ['now' => Dates::toDb($now), 'f' => $row['family_uuid']],
            );

            return null;
        }
        if (Dates::fromDb((string) $row['expires_at']) <= $now) {
            return null;
        }

        $this->db->executeStatement(
            'UPDATE iam_refresh_tokens SET rotated_at = :now WHERE uuid = :id',
            ['now' => Dates::toDb($now), 'id' => $row['uuid']],
        );

        return $this->issueInFamily(UserId::fromString((string) $row['user_uuid']), (string) $row['family_uuid']);
    }

    public function revoke(string $refreshToken): void
    {
        $this->db->executeStatement(
            'UPDATE iam_refresh_tokens SET revoked_at = :now
             WHERE family_uuid = (SELECT family_uuid FROM iam_refresh_tokens WHERE token_hash = :h) AND revoked_at IS NULL',
            ['now' => Dates::toDb($this->clock->now()), 'h' => SecretToken::hash($refreshToken)],
        );
    }

    public function revokeAll(UserId $userId, ?string $exceptRefreshToken = null): void
    {
        $keepFamily = null;
        if (null !== $exceptRefreshToken && '' !== $exceptRefreshToken) {
            $keepFamily = $this->db->fetchOne(
                'SELECT family_uuid FROM iam_refresh_tokens WHERE token_hash = :h AND user_uuid = :u',
                ['h' => SecretToken::hash($exceptRefreshToken), 'u' => $userId->value],
            );
        }

        $this->db->executeStatement(
            'UPDATE iam_refresh_tokens SET revoked_at = :now
             WHERE user_uuid = :u AND revoked_at IS NULL AND (CAST(:keep AS uuid) IS NULL OR family_uuid <> CAST(:keep AS uuid))',
            ['now' => Dates::toDb($this->clock->now()), 'u' => $userId->value, 'keep' => \is_string($keepFamily) ? $keepFamily : null],
        );
    }

    /**
     * Valida um access token e devolve o id do usuário, ou null.
     */
    public function verifyAccessToken(string $token): ?UserId
    {
        try {
            $claims = JWT::decode($token, new Key($this->secret, 'HS256'));
        } catch (\Throwable) {
            return null;
        }

        if (($claims->iss ?? null) !== self::ISSUER || !\is_string($claims->sub ?? null) || !UserId::isValid($claims->sub)) {
            return null;
        }

        return UserId::fromString($claims->sub);
    }

    private function issueInFamily(UserId $userId, string $familyId): IssuedSession
    {
        $now = $this->clock->now();
        $access = JWT::encode([
            'iss' => self::ISSUER,
            'sub' => $userId->value,
            'iat' => $now->getTimestamp(),
            'nbf' => $now->getTimestamp(),
            'exp' => $now->getTimestamp() + self::ACCESS_TTL,
            'jti' => Uuid::uuid7()->toString(),
        ], $this->secret, 'HS256');

        $refresh = SecretToken::generate();
        $expiresAt = $now->add(new \DateInterval(self::REFRESH_TTL));
        $this->db->insert('iam_refresh_tokens', [
            'uuid' => Uuid::uuid7()->toString(),
            'family_uuid' => $familyId,
            'user_uuid' => $userId->value,
            'token_hash' => SecretToken::hash($refresh),
            'expires_at' => Dates::toDb($expiresAt),
            'created_at' => Dates::toDb($now),
            'ip' => $this->request->ip(),
            'user_agent' => $this->request->userAgent(),
        ]);

        return new IssuedSession($userId, $access, self::ACCESS_TTL, $refresh, $expiresAt);
    }
}
