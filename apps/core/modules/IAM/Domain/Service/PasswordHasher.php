<?php

declare(strict_types=1);

namespace Modules\IAM\Domain\Service;

use Modules\IAM\Domain\ValueObject\HashedPassword;

interface PasswordHasher
{
    public function hash(string $plain): HashedPassword;

    public function verify(HashedPassword $hash, string $plain): bool;
}
