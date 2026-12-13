<?php

declare(strict_types=1);

namespace Modules\Store\Presentation\Http;

use Modules\Shared\Application\CommandBus;
use Modules\Shared\Presentation\Http\JsonBody;
use Modules\Shared\Presentation\Http\JsonResponder;
use Modules\Shared\Presentation\Validation\InputValidator;
use Modules\Store\Application\Command\CreateStore;
use Modules\Store\Application\View\StoreView;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Validator\Constraints as Assert;

#[AsController]
final readonly class CreateStoreAction
{
    public function __construct(private CommandBus $commands, private InputValidator $validator)
    {
    }

    #[Route('/api/stores', name: 'store_create', methods: ['POST'])]
    public function __invoke(Request $request, #[CurrentUser] UserInterface $user): JsonResponse
    {
        $data = $this->validator->validate(JsonBody::from($request), new Assert\Collection([
            'name' => [new Assert\NotBlank(), new Assert\Type('string'), new Assert\Length(min: 2, max: 120)],
        ]));

        /** @var StoreView $store */
        $store = $this->commands->dispatch(new CreateStore((string) $data['name'], $user->getUserIdentifier()));

        return JsonResponder::data(StorePresenter::present($store), 201);
    }
}
