<?php

declare(strict_types=1);

namespace Modules\Store\Infrastructure\Integration;

use Modules\IAM\Infrastructure\Integration\UserApi;
use Modules\Store\Application\Port\UserDirectory;

final readonly class UserDirectoryAdapter implements UserDirectory
{
    public function __construct(private UserApi $users)
    {
    }

    public function isEmailVerified(string $userId): bool
    {
        return true === $this->users->find($userId)?->emailVerified;
    }
}
