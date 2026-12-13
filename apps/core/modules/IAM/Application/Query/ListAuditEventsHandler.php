<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Query;

use Modules\IAM\Application\Port\AuditEntry;
use Modules\IAM\Application\Port\AuditLog;
use Modules\Shared\Application\QueryHandler;
use Modules\Shared\Domain\PaginatedResult;
use Modules\Shared\Domain\StoreId;

final readonly class ListAuditEventsHandler implements QueryHandler
{
    public function __construct(private AuditLog $audit)
    {
    }

    /** @return PaginatedResult<AuditEntry> */
    public function handle(ListAuditEvents $query): PaginatedResult
    {
        return $this->audit->listForStore(
            StoreId::fromString($query->storeId),
            max(1, $query->page),
            min(100, max(1, $query->perPage)),
        );
    }
}
