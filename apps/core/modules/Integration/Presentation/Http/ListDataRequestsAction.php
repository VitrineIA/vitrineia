<?php

declare(strict_types=1);

namespace Modules\Integration\Presentation\Http;

use Modules\Integration\Application\Query\ListDataRequests;
use Modules\Integration\Application\View\DataRequestView;
use Modules\Shared\Application\QueryBus;
use Modules\Shared\Presentation\Http\JsonResponder;
use Modules\Shared\Presentation\Security\RequiresPermission;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final readonly class ListDataRequestsAction
{
    public function __construct(private QueryBus $queries)
    {
    }

    #[Route('/api/stores/{storeId}/integrations/nuvemshop/data-requests', name: 'integration_data_requests', methods: ['GET'])]
    #[RequiresPermission('integration.manage')]
    public function __invoke(string $storeId): JsonResponse
    {
        /** @var list<DataRequestView> $requests */
        $requests = $this->queries->ask(new ListDataRequests($storeId));

        return JsonResponder::data(array_map(static fn (DataRequestView $dataRequest) => [
            'id' => $dataRequest->id,
            'customerId' => $dataRequest->customerId,
            'requestedAt' => JsonResponder::date($dataRequest->requestedAt),
        ], $requests));
    }
}
