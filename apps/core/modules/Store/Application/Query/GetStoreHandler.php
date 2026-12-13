<?php

declare(strict_types=1);

namespace Modules\Store\Application\Query;

use Modules\Shared\Application\QueryHandler;
use Modules\Shared\Domain\StoreId;
use Modules\Store\Application\View\StoreView;
use Modules\Store\Domain\Exception\StoreException;
use Modules\Store\Domain\Repository\StoreRepository;

final readonly class GetStoreHandler implements QueryHandler
{
    public function __construct(private StoreRepository $stores)
    {
    }

    public function handle(GetStore $query): StoreView
    {
        $store = $this->stores->findById(StoreId::fromString($query->storeId)) ?? throw StoreException::notFound();

        return StoreView::from($store);
    }
}
