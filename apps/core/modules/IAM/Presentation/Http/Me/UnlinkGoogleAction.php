<?php

declare(strict_types=1);

namespace Modules\IAM\Presentation\Http\Me;

use Modules\IAM\Application\Command\UnlinkGoogle;
use Modules\IAM\Infrastructure\Security\SecurityUser;
use Modules\Shared\Application\CommandBus;
use Modules\Shared\Presentation\Http\JsonResponder;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[AsController]
final readonly class UnlinkGoogleAction
{
    public function __construct(private CommandBus $commands)
    {
    }

    #[Route('/api/me/google', name: 'me_google_unlink', methods: ['DELETE'])]
    public function __invoke(#[CurrentUser] SecurityUser $user): Response
    {
        $this->commands->dispatch(new UnlinkGoogle($user->id->value));

        return JsonResponder::noContent();
    }
}
