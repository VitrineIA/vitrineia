<?php

declare(strict_types=1);

namespace Modules\Integration\Application\Port;

use Modules\Shared\Domain\StoreId;

interface TokenCipher
{
    public function encrypt(StoreId $storeId, #[\SensitiveParameter] string $token): string;

    /** Null when it was encrypted for another store or with another key. */
    public function decrypt(StoreId $storeId, string $encryptedToken): ?string;
}
