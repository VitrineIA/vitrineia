<?php

declare(strict_types=1);

namespace Modules\Integration\Presentation\Http;

use Modules\Integration\Application\Query\ExportCustomerData;
use Modules\Shared\Application\QueryBus;
use Modules\Shared\Presentation\Http\JsonResponder;
use Modules\Shared\Presentation\Security\RequiresPermission;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final readonly class ExportCustomerDataAction
{
    public function __construct(private QueryBus $queries)
    {
    }

    #[Route('/api/stores/{storeId}/integrations/nuvemshop/data-requests/{requestId}', name: 'integration_data_request_export', methods: ['GET'])]
    #[RequiresPermission('integration.manage')]
    public function __invoke(string $storeId, string $requestId): JsonResponse
    {
        /** @var array<string, mixed> $data */
        $data = $this->queries->ask(new ExportCustomerData($storeId, $requestId));
        $response = JsonResponder::data($data);
        $response->headers->set('Cache-Control', 'no-store');

        return $response;
    }
}
