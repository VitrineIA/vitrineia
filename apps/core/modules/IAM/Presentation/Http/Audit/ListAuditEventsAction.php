<?php

declare(strict_types=1);

namespace Modules\IAM\Presentation\Http\Audit;

use Modules\IAM\Application\Port\AuditEntry;
use Modules\IAM\Application\Query\ListAuditEvents;
use Modules\IAM\Presentation\Http\IamPresenter;
use Modules\Shared\Application\QueryBus;
use Modules\Shared\Domain\PaginatedResult;
use Modules\Shared\Presentation\Http\JsonResponder;
use Modules\Shared\Presentation\Security\RequiresPermission;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final readonly class ListAuditEventsAction
{
    public function __construct(private QueryBus $queries)
    {
    }

    #[Route('/api/stores/{storeId}/audit-events', name: 'audit_events', methods: ['GET'])]
    #[RequiresPermission('audit.view')]
    public function __invoke(string $storeId, Request $request): JsonResponse
    {
        /** @var PaginatedResult<AuditEntry> $result */
        $result = $this->queries->ask(new ListAuditEvents(
            $storeId,
            max(1, $request->query->getInt('page', 1)),
            $request->query->getInt('perPage', 20),
        ));

        return JsonResponder::json([
            'data' => array_map(IamPresenter::auditEvent(...), $result->items),
            'meta' => ['page' => $result->page, 'perPage' => $result->perPage, 'total' => $result->total],
        ]);
    }
}
