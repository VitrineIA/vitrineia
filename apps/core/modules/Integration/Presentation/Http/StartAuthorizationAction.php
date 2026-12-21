<?php

declare(strict_types=1);

namespace Modules\Integration\Presentation\Http;

use Modules\Integration\Application\Command\StartAuthorization;
use Modules\Shared\Application\CommandBus;
use Modules\Shared\Presentation\Http\JsonResponder;
use Modules\Shared\Presentation\Security\RequiresPermission;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[AsController]
final readonly class StartAuthorizationAction
{
    public function __construct(private CommandBus $commands)
    {
    }

    #[Route('/api/stores/{storeId}/integrations/nuvemshop/authorization', name: 'integration_authorization_start', methods: ['POST'])]
    #[RequiresPermission('integration.manage')]
    public function __invoke(string $storeId, #[CurrentUser] UserInterface $user): JsonResponse
    {
        /** @var string $url */
        $url = $this->commands->dispatch(new StartAuthorization($storeId, $user->getUserIdentifier()));

        return JsonResponder::json(['url' => $url]);
    }
}
