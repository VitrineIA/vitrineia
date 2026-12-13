<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Command;

use Modules\IAM\Application\Port\GoogleIdentityProvider;
use Modules\IAM\Application\Port\OAuthStateStore;
use Modules\IAM\Domain\ValueObject\ExternalIdentity;
use Modules\IAM\Domain\ValueObject\UserId;
use Modules\Shared\Application\CommandHandler;

final readonly class StartGoogleAuthHandler implements CommandHandler
{
    public const string INTENT_LOGIN = 'login';
    public const string INTENT_LINK = 'link';

    public function __construct(
        private OAuthStateStore $states,
        private GoogleIdentityProvider $google,
    ) {
    }

    /** @return string URL de autorização do Google */
    public function handle(StartGoogleAuth $command): string
    {
        $intent = self::INTENT_LINK === $command->intent ? self::INTENT_LINK : self::INTENT_LOGIN;
        $start = $this->states->start(
            ExternalIdentity::GOOGLE,
            $intent,
            null !== $command->userId ? UserId::fromString($command->userId) : null,
            $command->invitationToken,
            self::safeRedirect($command->redirectTo),
        );

        return $this->google->authorizationUrl($start->state, $start->nonce, $start->codeChallenge);
    }

    /** Aceita só caminhos relativos do próprio front (evita open redirect). */
    public static function safeRedirect(?string $path): ?string
    {
        if (null === $path || '' === $path || !str_starts_with($path, '/') || str_starts_with($path, '//') || str_contains($path, '\\')) {
            return null;
        }

        return mb_substr($path, 0, 255);
    }
}
