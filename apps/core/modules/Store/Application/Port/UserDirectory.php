<?php

declare(strict_types=1);

namespace Modules\Store\Application\Port;

/**
 * Gateway (ACL) para o contexto IAM.
 */
interface UserDirectory
{
    public function isEmailVerified(string $userId): bool;
}
