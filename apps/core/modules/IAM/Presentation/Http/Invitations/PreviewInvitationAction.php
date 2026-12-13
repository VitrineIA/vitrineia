<?php

declare(strict_types=1);

namespace Modules\IAM\Presentation\Http\Invitations;

use Modules\IAM\Application\Query\PreviewInvitation;
use Modules\IAM\Application\View\InvitationPreview;
use Modules\IAM\Presentation\Http\IamPresenter;
use Modules\Shared\Application\QueryBus;
use Modules\Shared\Presentation\Http\JsonResponder;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final readonly class PreviewInvitationAction
{
    public function __construct(private QueryBus $queries)
    {
    }

    #[Route('/api/invitations/{token}', name: 'invitations_preview', methods: ['GET'], requirements: ['token' => '[A-Za-z0-9_\-]{16,128}'])]
    public function __invoke(string $token): JsonResponse
    {
        /** @var InvitationPreview $preview */
        $preview = $this->queries->ask(new PreviewInvitation($token));

        return JsonResponder::data(IamPresenter::preview($preview));
    }
}
