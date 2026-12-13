<?php

declare(strict_types=1);

namespace Modules\IAM\Infrastructure\Persistence;

use Doctrine\DBAL\Connection;
use Modules\IAM\Domain\Invitation;
use Modules\IAM\Domain\Repository\InvitationRepository;
use Modules\IAM\Domain\ValueObject\InvitationId;
use Modules\IAM\Domain\ValueObject\InvitationStatus;
use Modules\IAM\Domain\ValueObject\Role;
use Modules\IAM\Domain\ValueObject\UserId;
use Modules\Shared\Domain\Email;
use Modules\Shared\Domain\StoreId;
use Modules\Shared\Infrastructure\Persistence\Dates;
use Modules\Shared\Infrastructure\Persistence\Reflector;

final readonly class DbalInvitationRepository implements InvitationRepository
{
    public function __construct(private Connection $db)
    {
    }

    public function nextIdentity(): InvitationId
    {
        return InvitationId::generate();
    }

    public function save(Invitation $invitation): void
    {
        $this->db->executeStatement(
            'INSERT INTO iam_invitations (uuid, store_uuid, email, role, invited_by, token_hash, status, expires_at, created_at, accepted_at, accepted_by)
             VALUES (:uuid, :store, :email, :role, :invited_by, :token, :status, :expires, :created, :accepted_at, :accepted_by)
             ON CONFLICT (uuid) DO UPDATE SET token_hash = EXCLUDED.token_hash, status = EXCLUDED.status,
               expires_at = EXCLUDED.expires_at, accepted_at = EXCLUDED.accepted_at, accepted_by = EXCLUDED.accepted_by',
            [
                'uuid' => $invitation->id->value,
                'store' => $invitation->storeId->value,
                'email' => $invitation->email->value,
                'role' => $invitation->role->value,
                'invited_by' => $invitation->invitedBy->value,
                'token' => $invitation->tokenHash,
                'status' => $invitation->status->value,
                'expires' => Dates::toDb($invitation->expiresAt),
                'created' => Dates::toDb($invitation->createdAt),
                'accepted_at' => Dates::toDbOrNull($invitation->acceptedAt),
                'accepted_by' => $invitation->acceptedBy?->value,
            ],
        );
    }

    public function findById(InvitationId $id): ?Invitation
    {
        return $this->one('uuid = :v', ['v' => $id->value]);
    }

    public function findByTokenHash(string $tokenHash): ?Invitation
    {
        return $this->one('token_hash = :v', ['v' => $tokenHash]);
    }

    public function findPendingFor(StoreId $storeId, Email $email, \DateTimeImmutable $now): ?Invitation
    {
        return $this->one(
            'store_uuid = :store AND email = :email AND status = :pending AND expires_at > :now',
            ['store' => $storeId->value, 'email' => $email->value, 'pending' => InvitationStatus::Pending->value, 'now' => Dates::toDb($now)],
        );
    }

    public function listPending(StoreId $storeId, \DateTimeImmutable $now): array
    {
        $rows = $this->db->fetchAllAssociative(
            'SELECT * FROM iam_invitations WHERE store_uuid = :store AND status = :pending ORDER BY created_at DESC',
            ['store' => $storeId->value, 'pending' => InvitationStatus::Pending->value],
        );

        return array_map($this->hydrate(...), $rows);
    }

    /**
     * @param array<string, string> $params
     */
    private function one(string $where, array $params): ?Invitation
    {
        $row = $this->db->fetchAssociative("SELECT * FROM iam_invitations WHERE {$where} LIMIT 1", $params);

        return false === $row ? null : $this->hydrate($row);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): Invitation
    {
        return Reflector::hydrate(Invitation::class, [
            'id' => InvitationId::fromString((string) $row['uuid']),
            'storeId' => StoreId::fromString((string) $row['store_uuid']),
            'email' => new Email((string) $row['email']),
            'role' => Role::from((string) $row['role']),
            'invitedBy' => UserId::fromString((string) $row['invited_by']),
            'tokenHash' => (string) $row['token_hash'],
            'status' => InvitationStatus::from((string) $row['status']),
            'expiresAt' => Dates::fromDb((string) $row['expires_at']),
            'createdAt' => Dates::fromDb((string) $row['created_at']),
            'acceptedAt' => Dates::fromDbOrNull($row['accepted_at']),
            'acceptedBy' => null !== $row['accepted_by'] ? UserId::fromString((string) $row['accepted_by']) : null,
        ]);
    }
}
