<?php

declare(strict_types=1);

namespace Modules\IAM\Presentation\Http\Google;

use Modules\IAM\Application\Command\StartGoogleAuth;
use Modules\IAM\Application\Command\StartGoogleAuthHandler;
use Modules\IAM\Infrastructure\Security\SecurityUser;
use Modules\Shared\Application\CommandBus;
use Modules\Shared\Presentation\Http\ApiException;
use Modules\Shared\Presentation\Http\JsonBody;
use Modules\Shared\Presentation\Http\JsonResponder;
use Modules\Shared\Presentation\Validation\InputValidator;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints as Assert;

#[AsController]
final readonly class GoogleUrlAction
{
    public function __construct(private CommandBus $commands, private InputValidator $validator, private Security $security)
    {
    }

    #[Route('/api/auth/google/url', name: 'auth_google_url', methods: ['POST'])]
    public function __invoke(Request $request): JsonResponse
    {
        $data = $this->validator->validate(JsonBody::from($request), new Assert\Collection([
            'intent' => new Assert\Optional([new Assert\Choice(choices: [StartGoogleAuthHandler::INTENT_LOGIN, StartGoogleAuthHandler::INTENT_LINK])]),
            'invitationToken' => new Assert\Optional([new Assert\Type('string'), new Assert\Length(max: 512)]),
            'redirectTo' => new Assert\Optional([new Assert\Type('string'), new Assert\Length(max: 255)]),
        ]));

        $intent = (string) ($data['intent'] ?? StartGoogleAuthHandler::INTENT_LOGIN);
        $user = $this->security->getUser();
        if (StartGoogleAuthHandler::INTENT_LINK === $intent && !$user instanceof SecurityUser) {
            throw ApiException::unauthenticated();
        }

        /** @var string $url */
        $url = $this->commands->dispatch(new StartGoogleAuth(
            $intent,
            StartGoogleAuthHandler::INTENT_LINK === $intent && $user instanceof SecurityUser ? $user->id->value : null,
            isset($data['invitationToken']) ? (string) $data['invitationToken'] : null,
            isset($data['redirectTo']) ? (string) $data['redirectTo'] : null,
        ));

        return JsonResponder::json(['url' => $url]);
    }
}
