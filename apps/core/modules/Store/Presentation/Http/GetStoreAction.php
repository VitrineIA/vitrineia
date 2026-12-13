<?php

declare(strict_types=1);

namespace Modules\Store\Presentation\Http;

use Modules\Shared\Application\QueryBus;
use Modules\Shared\Presentation\Http\JsonResponder;
use Modules\Shared\Presentation\Security\RequiresPermission;
use Modules\Store\Application\Query\GetStore;
use Modules\Store\Application\View\StoreView;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final readonly class GetStoreAction
{
    public function __construct(private QueryBus $queries)
    {
    }

    #[Route('/api/stores/{storeId}', name: 'store_show', methods: ['GET'])]
    #[RequiresPermission('store.view')]
    public function __invoke(string $storeId): JsonResponse
    {
        /** @var StoreView $store */
        $store = $this->queries->ask(new GetStore($storeId));

        return JsonResponder::data(StorePresenter::present($store));
    }
}
