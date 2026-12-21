<?php

declare(strict_types=1);

namespace Modules\Integration\Presentation\Http;

use Modules\Integration\Application\Query\GetConnection;
use Modules\Integration\Application\View\ConnectionView;
use Modules\Shared\Application\QueryBus;
use Modules\Shared\Presentation\Http\JsonResponder;
use Modules\Shared\Presentation\Security\RequiresPermission;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final readonly class GetConnectionAction
{
    public function __construct(private QueryBus $queries)
    {
    }

    #[Route('/api/stores/{storeId}/integrations/nuvemshop', name: 'integration_connection_show', methods: ['GET'])]
    #[RequiresPermission('store.view')]
    public function __invoke(string $storeId): JsonResponse
    {
        /** @var ConnectionView $view */
        $view = $this->queries->ask(new GetConnection($storeId));

        return JsonResponder::data(ConnectionPresenter::present($view));
    }
}
