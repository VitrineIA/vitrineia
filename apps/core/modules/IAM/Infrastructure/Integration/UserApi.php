<?php

declare(strict_types=1);

namespace Modules\IAM\Infrastructure\Integration;

use Modules\IAM\Domain\Repository\UserRepository;
use Modules\IAM\Domain\ValueObject\UserId;
use Modules\IAM\Infrastructure\Integration\Dto\UserData;

/**
 * API pública do IAM para outros bounded contexts. Expõe só dados, nunca o agregado.
 */
final readonly class UserApi
{
    public function __construct(private UserRepository $users)
    {
    }

    public function find(string $userId): ?UserData
    {
        if (!UserId::isValid($userId)) {
            return null;
        }
        $user = $this->users->findById(UserId::fromString($userId));

        return null === $user ? null : new UserData($user->id->value, $user->name, $user->email->value, $user->isEmailVerified());
    }
}
