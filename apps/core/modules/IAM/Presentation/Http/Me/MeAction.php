<?php

declare(strict_types=1);

namespace Modules\IAM\Presentation\Http\Me;

use Modules\IAM\Application\Query\GetMe;
use Modules\IAM\Application\View\MeView;
use Modules\IAM\Infrastructure\Security\SecurityUser;
use Modules\IAM\Presentation\Http\IamPresenter;
use Modules\Shared\Application\QueryBus;
use Modules\Shared\Presentation\Http\JsonResponder;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[AsController]
final readonly class MeAction
{
    public function __construct(private QueryBus $queries)
    {
    }

    #[Route('/api/me', name: 'me_show', methods: ['GET'])]
    public function __invoke(#[CurrentUser] SecurityUser $user): JsonResponse
    {
        /** @var MeView $me */
        $me = $this->queries->ask(new GetMe($user->id->value));

        return JsonResponder::json(IamPresenter::me($me));
    }
}
