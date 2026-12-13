<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Port;

use Modules\IAM\Domain\ValueObject\UserId;
use Modules\Shared\Domain\PaginatedResult;
use Modules\Shared\Domain\StoreId;

interface AuditLog
{
    /**
     * @param array<string, scalar|null> $metadata
     */
    public function record(string $action, ?StoreId $storeId, ?UserId $actorId, ?string $targetId, array $metadata = []): void;

    /**
     * @return PaginatedResult<AuditEntry>
     */
    public function listForStore(StoreId $storeId, int $page, int $perPage): PaginatedResult;
}
