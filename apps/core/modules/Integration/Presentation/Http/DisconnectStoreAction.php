<?php

declare(strict_types=1);

namespace Modules\Integration\Presentation\Http;

use Modules\Integration\Application\Command\DisconnectStore;
use Modules\Shared\Application\CommandBus;
use Modules\Shared\Presentation\Http\JsonResponder;
use Modules\Shared\Presentation\Security\RequiresPermission;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final readonly class DisconnectStoreAction
{
    public function __construct(private CommandBus $commands)
    {
    }

    #[Route('/api/stores/{storeId}/integrations/nuvemshop', name: 'integration_disconnect', methods: ['DELETE'])]
    #[RequiresPermission('integration.manage')]
    public function __invoke(string $storeId): Response
    {
        $this->commands->dispatch(new DisconnectStore($storeId));

        return JsonResponder::noContent();
    }
}
