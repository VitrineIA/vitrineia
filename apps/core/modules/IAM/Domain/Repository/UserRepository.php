<?php

declare(strict_types=1);

namespace Modules\IAM\Domain\Repository;

use Modules\IAM\Domain\User;
use Modules\IAM\Domain\ValueObject\UserId;
use Modules\Shared\Domain\Email;

interface UserRepository
{
    public function nextIdentity(): UserId;

    public function save(User $user): void;

    public function findById(UserId $id): ?User;

    public function findByEmail(Email $email): ?User;

    public function findByExternalIdentity(string $provider, string $subject): ?User;

    /**
     * @param list<UserId> $ids
     *
     * @return array<string, User> indexados pelo UUID
     */
    public function findManyByIds(array $ids): array;
}
