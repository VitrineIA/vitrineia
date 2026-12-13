<?php

declare(strict_types=1);

namespace Modules\IAM\Infrastructure\Persistence;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Modules\IAM\Domain\Member;
use Modules\IAM\Domain\Repository\TeamRepository;
use Modules\IAM\Domain\Team;
use Modules\IAM\Domain\ValueObject\Role;
use Modules\IAM\Domain\ValueObject\UserId;
use Modules\Shared\Domain\StoreId;
use Modules\Shared\Infrastructure\Persistence\Dates;
use Modules\Shared\Infrastructure\Persistence\Reflector;

/**
 * A equipe é persistida como as memberships da loja (iam_memberships).
 */
final readonly class DbalTeamRepository implements TeamRepository
{
    public function __construct(private Connection $db)
    {
    }

    public function save(Team $team): void
    {
        $userIds = [];
        foreach ($team->members() as $member) {
            $userIds[] = $member->userId->value;
            $this->db->executeStatement(
                'INSERT INTO iam_memberships (store_uuid, user_uuid, role, joined_at)
                 VALUES (:store, :user, :role, :joined)
                 ON CONFLICT (store_uuid, user_uuid) DO UPDATE SET role = EXCLUDED.role',
                [
                    'store' => $team->storeId->value,
                    'user' => $member->userId->value,
                    'role' => $member->role->value,
                    'joined' => Dates::toDb($member->joinedAt),
                ],
            );
        }

        $this->db->executeStatement(
            'DELETE FROM iam_memberships WHERE store_uuid = :store AND user_uuid NOT IN (:users)',
            ['store' => $team->storeId->value, 'users' => $userIds],
            ['users' => ArrayParameterType::STRING],
        );
    }

    public function findByStore(StoreId $storeId): ?Team
    {
        $rows = $this->db->fetchAllAssociative(
            'SELECT user_uuid, role, joined_at FROM iam_memberships WHERE store_uuid = :store ORDER BY joined_at, id',
            ['store' => $storeId->value],
        );
        if ([] === $rows) {
            return null;
        }

        $members = [];
        foreach ($rows as $row) {
            $userId = UserId::fromString((string) $row['user_uuid']);
            $members[$userId->value] = new Member($userId, Role::from((string) $row['role']), Dates::fromDb((string) $row['joined_at']));
        }

        return Reflector::hydrate(Team::class, ['storeId' => $storeId, 'members' => $members]);
    }

    public function roleOf(StoreId $storeId, UserId $userId): ?Role
    {
        $role = $this->db->fetchOne(
            'SELECT role FROM iam_memberships WHERE store_uuid = :store AND user_uuid = :user',
            ['store' => $storeId->value, 'user' => $userId->value],
        );

        return \is_string($role) ? Role::from($role) : null;
    }

    public function membershipsOf(UserId $userId): array
    {
        $rows = $this->db->fetchAllAssociative(
            'SELECT store_uuid, role FROM iam_memberships WHERE user_uuid = :user ORDER BY joined_at',
            ['user' => $userId->value],
        );

        return array_map(
            static fn (array $row) => ['storeId' => StoreId::fromString((string) $row['store_uuid']), 'role' => Role::from((string) $row['role'])],
            $rows,
        );
    }
}
