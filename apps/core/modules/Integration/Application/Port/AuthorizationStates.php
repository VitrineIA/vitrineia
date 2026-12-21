<?php

declare(strict_types=1);

namespace Modules\Integration\Application\Port;

use Modules\Shared\Domain\StoreId;

/**
 * Protects the OAuth flow against forged requests: the state only works for the user and store that started it.
 */
interface AuthorizationStates
{
    public function start(StoreId $storeId, string $userId): string;

    /** Single use, expires in 10 minutes. */
    public function consume(StoreId $storeId, string $userId, string $state): bool;
}
