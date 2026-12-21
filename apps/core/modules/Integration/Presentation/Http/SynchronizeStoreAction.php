<?php

declare(strict_types=1);

namespace Modules\Integration\Presentation\Http;

use Modules\Integration\Application\Command\SynchronizeStore;
use Modules\Shared\Application\CommandBus;
use Modules\Shared\Presentation\Http\JsonResponder;
use Modules\Shared\Presentation\Security\RequiresPermission;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final readonly class SynchronizeStoreAction
{
    public function __construct(private CommandBus $commands)
    {
    }

    #[Route('/api/stores/{storeId}/integrations/nuvemshop/synchronization', name: 'integration_synchronize', methods: ['POST'])]
    #[RequiresPermission('integration.manage')]
    public function __invoke(string $storeId): Response
    {
        $this->commands->dispatch(new SynchronizeStore($storeId));

        return JsonResponder::accepted();
    }
}
