<?php

declare(strict_types=1);

namespace Modules\Integration\Presentation\Http;

use Modules\Integration\Application\Command\ConnectStore;
use Modules\Integration\Application\Query\GetConnection;
use Modules\Integration\Application\View\ConnectionView;
use Modules\Shared\Application\CommandBus;
use Modules\Shared\Application\QueryBus;
use Modules\Shared\Presentation\Http\JsonBody;
use Modules\Shared\Presentation\Http\JsonResponder;
use Modules\Shared\Presentation\Security\RequiresPermission;
use Modules\Shared\Presentation\Validation\InputValidator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Validator\Constraints as Assert;

/** Last step of the OAuth flow, called by the dashboard with the merchant's session (ADR 0014). */
#[AsController]
final readonly class ConnectStoreAction
{
    public function __construct(private CommandBus $commands, private QueryBus $queries, private InputValidator $validator)
    {
    }

    #[Route('/api/stores/{storeId}/integrations/nuvemshop', name: 'integration_connect', methods: ['POST'])]
    #[RequiresPermission('integration.manage')]
    public function __invoke(string $storeId, Request $request, #[CurrentUser] UserInterface $user): JsonResponse
    {
        $data = $this->validator->validate(JsonBody::from($request), new Assert\Collection([
            'code' => [new Assert\NotBlank(), new Assert\Type('string'), new Assert\Length(max: 512)],
            'state' => [new Assert\NotBlank(), new Assert\Type('string'), new Assert\Length(max: 512)],
        ]));
        $this->commands->dispatch(new ConnectStore($storeId, $user->getUserIdentifier(), (string) $data['code'], (string) $data['state']));
        /** @var ConnectionView $view */
        $view = $this->queries->ask(new GetConnection($storeId));

        return JsonResponder::data(ConnectionPresenter::present($view), 201);
    }
}
