<?php

declare(strict_types=1);

namespace Modules\Integration\Application\Query;

use Modules\Integration\Application\Port\DataRequests;
use Modules\Integration\Application\View\DataRequestView;
use Modules\Shared\Application\QueryHandler;
use Modules\Shared\Domain\StoreId;

final readonly class ListDataRequestsHandler implements QueryHandler
{
    public function __construct(private DataRequests $dataRequests)
    {
    }

    /** @return list<DataRequestView> */
    public function handle(ListDataRequests $query): array
    {
        return $this->dataRequests->list(StoreId::fromString($query->storeId));
    }
}
