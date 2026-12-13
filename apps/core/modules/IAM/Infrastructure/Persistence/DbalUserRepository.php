<?php

declare(strict_types=1);

namespace Modules\IAM\Infrastructure\Persistence;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Modules\IAM\Domain\Repository\UserRepository;
use Modules\IAM\Domain\User;
use Modules\IAM\Domain\ValueObject\ExternalIdentity;
use Modules\IAM\Domain\ValueObject\HashedPassword;
use Modules\IAM\Domain\ValueObject\UserId;
use Modules\Shared\Domain\Email;
use Modules\Shared\Infrastructure\Persistence\Dates;
use Modules\Shared\Infrastructure\Persistence\Reflector;

final readonly class DbalUserRepository implements UserRepository
{
    public function __construct(private Connection $db)
    {
    }

    public function nextIdentity(): UserId
    {
        return UserId::generate();
    }

    public function save(User $user): void
    {
        $this->db->executeStatement(
            'INSERT INTO iam_users (uuid, email, name, password_hash, email_verified_at, created_at, updated_at)
             VALUES (:uuid, :email, :name, :password, :verified, :created, :updated)
             ON CONFLICT (uuid) DO UPDATE SET email = EXCLUDED.email, name = EXCLUDED.name,
               password_hash = EXCLUDED.password_hash, email_verified_at = EXCLUDED.email_verified_at,
               updated_at = EXCLUDED.updated_at',
            [
                'uuid' => $user->id->value,
                'email' => $user->email->value,
                'name' => $user->name,
                'password' => $user->password?->value,
                'verified' => Dates::toDbOrNull($user->emailVerifiedAt),
                'created' => Dates::toDb($user->createdAt),
                'updated' => Dates::toDb($user->updatedAt),
            ],
        );

        $providers = [];
        foreach ($user->externalIdentities as $identity) {
            $providers[] = $identity->provider;
            $this->db->executeStatement(
                'INSERT INTO iam_external_identities (user_uuid, provider, subject, linked_at)
                 VALUES (:user, :provider, :subject, :linked)
                 ON CONFLICT (user_uuid, provider) DO UPDATE SET subject = EXCLUDED.subject',
                ['user' => $user->id->value, 'provider' => $identity->provider, 'subject' => $identity->subject, 'linked' => Dates::toDb($identity->linkedAt)],
            );
        }
        $this->db->executeStatement(
            [] === $providers
                ? 'DELETE FROM iam_external_identities WHERE user_uuid = :user'
                : 'DELETE FROM iam_external_identities WHERE user_uuid = :user AND provider NOT IN (:providers)',
            ['user' => $user->id->value, 'providers' => $providers],
            ['providers' => ArrayParameterType::STRING],
        );
    }

    public function findById(UserId $id): ?User
    {
        return $this->findOneBy('u.uuid = :v', $id->value);
    }

    public function findByEmail(Email $email): ?User
    {
        return $this->findOneBy('u.email = :v', $email->value);
    }

    public function findByExternalIdentity(string $provider, string $subject): ?User
    {
        $uuid = $this->db->fetchOne(
            'SELECT user_uuid FROM iam_external_identities WHERE provider = :p AND subject = :s',
            ['p' => $provider, 's' => $subject],
        );

        return \is_string($uuid) ? $this->findById(UserId::fromString($uuid)) : null;
    }

    public function findManyByIds(array $ids): array
    {
        if ([] === $ids) {
            return [];
        }
        $rows = $this->db->fetchAllAssociative(
            'SELECT u.* FROM iam_users u WHERE u.uuid IN (:ids)',
            ['ids' => array_map(static fn (UserId $id) => $id->value, $ids)],
            ['ids' => ArrayParameterType::STRING],
        );

        $users = [];
        foreach ($rows as $row) {
            $user = $this->hydrate($row);
            $users[$user->id->value] = $user;
        }

        return $users;
    }

    private function findOneBy(string $where, string $value): ?User
    {
        $row = $this->db->fetchAssociative("SELECT u.* FROM iam_users u WHERE {$where}", ['v' => $value]);

        return false === $row ? null : $this->hydrate($row);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): User
    {
        $identities = [];
        foreach ($this->db->fetchAllAssociative(
            'SELECT provider, subject, linked_at FROM iam_external_identities WHERE user_uuid = :u',
            ['u' => $row['uuid']],
        ) as $identity) {
            $identities[(string) $identity['provider']] = new ExternalIdentity(
                (string) $identity['provider'],
                (string) $identity['subject'],
                Dates::fromDb((string) $identity['linked_at']),
            );
        }

        return Reflector::hydrate(User::class, [
            'id' => UserId::fromString((string) $row['uuid']),
            'email' => new Email((string) $row['email']),
            'name' => (string) $row['name'],
            'password' => null !== $row['password_hash'] ? new HashedPassword((string) $row['password_hash']) : null,
            'emailVerifiedAt' => Dates::fromDbOrNull($row['email_verified_at']),
            'externalIdentities' => $identities,
            'createdAt' => Dates::fromDb((string) $row['created_at']),
            'updatedAt' => Dates::fromDb((string) $row['updated_at']),
        ]);
    }
}
