<?php

declare(strict_types=1);

namespace Modules\Integration\Application\Query;

use Modules\Integration\Application\Port\DataRequests;
use Modules\Integration\Domain\Exception\IntegrationException;
use Modules\Shared\Application\QueryHandler;
use Modules\Shared\Domain\StoreId;

final readonly class ExportCustomerDataHandler implements QueryHandler
{
    public function __construct(private DataRequests $dataRequests)
    {
    }

    /** @return array<string, mixed> */
    public function handle(ExportCustomerData $query): array
    {
        return $this->dataRequests->export(StoreId::fromString($query->storeId), $query->requestId)
            ?? throw IntegrationException::dataRequestNotFound();
    }
}
