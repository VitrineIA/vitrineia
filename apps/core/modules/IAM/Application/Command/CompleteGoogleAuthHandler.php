<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Command;

use Modules\IAM\Application\Port\GoogleAuthFailed;
use Modules\IAM\Application\Port\GoogleIdentityProvider;
use Modules\IAM\Application\Port\GoogleProfile;
use Modules\IAM\Application\Port\OAuthPending;
use Modules\IAM\Application\Port\OAuthStateStore;
use Modules\IAM\Application\Port\SessionTokens;
use Modules\IAM\Application\Support\SecretToken;
use Modules\IAM\Application\View\GoogleAuthResult;
use Modules\IAM\Domain\Event\UserLoggedIn;
use Modules\IAM\Domain\Exception\IamException;
use Modules\IAM\Domain\Repository\InvitationRepository;
use Modules\IAM\Domain\Repository\UserRepository;
use Modules\IAM\Domain\User;
use Modules\IAM\Domain\ValueObject\ExternalIdentity;
use Modules\Shared\Application\CommandHandler;
use Modules\Shared\Application\EventDispatcher;
use Modules\Shared\Application\EventDispatchingHandler;
use Modules\Shared\Application\TransactionManager;
use Modules\Shared\Domain\Clock;
use Modules\Shared\Domain\Email;

/**
 * Callback do Google. Cenários (spec #16):
 * - usuário já vinculado: login;
 * - e-mail de conta existente: vincula (só com e-mail verificado pelo Google) e faz login;
 * - novo usuário: cria conta sem senha, já verificada;
 * - intent=link: vincula à conta autenticada que iniciou o fluxo.
 */
final class CompleteGoogleAuthHandler extends EventDispatchingHandler implements CommandHandler
{
    public function __construct(
        private readonly OAuthStateStore $states,
        private readonly GoogleIdentityProvider $google,
        private readonly UserRepository $users,
        private readonly InvitationRepository $invitations,
        private readonly SessionTokens $sessions,
        private readonly TransactionManager $transaction,
        private readonly Clock $clock,
        EventDispatcher $dispatcher,
    ) {
        parent::__construct($dispatcher);
    }

    public function handle(CompleteGoogleAuth $command): GoogleAuthResult
    {
        $pending = $this->states->consume(ExternalIdentity::GOOGLE, $command->state);
        if (null === $pending) {
            return GoogleAuthResult::failure(StartGoogleAuthHandler::INTENT_LOGIN, 'invalid_state');
        }
        if (null !== $command->error || null === $command->code || '' === $command->code) {
            return GoogleAuthResult::failure($pending->intent, 'google_denied', $pending->redirectTo);
        }

        try {
            $profile = $this->google->fetchProfile($command->code, $pending->codeVerifier, $pending->nonce);
        } catch (GoogleAuthFailed) {
            return GoogleAuthResult::failure($pending->intent, 'provider_error', $pending->redirectTo);
        }

        if (!$profile->emailVerified) {
            return GoogleAuthResult::failure($pending->intent, 'email_not_verified', $pending->redirectTo);
        }

        try {
            $email = new Email($profile->email);
        } catch (\InvalidArgumentException) {
            return GoogleAuthResult::failure($pending->intent, 'provider_error', $pending->redirectTo);
        }

        try {
            return StartGoogleAuthHandler::INTENT_LINK === $pending->intent
                ? $this->link($pending, $profile)
                : $this->login($pending, $profile, $email);
        } catch (IamException $exception) {
            return GoogleAuthResult::failure($pending->intent, $exception->errorCode(), $pending->redirectTo);
        }
    }

    private function link(OAuthPending $pending, GoogleProfile $profile): GoogleAuthResult
    {
        if (null === $pending->userId) {
            return GoogleAuthResult::failure($pending->intent, 'invalid_state', $pending->redirectTo);
        }

        return $this->transaction->run(function () use ($pending, $profile) {
            $user = $this->users->findById($pending->userId) ?? throw IamException::userNotFound();
            $owner = $this->users->findByExternalIdentity(ExternalIdentity::GOOGLE, $profile->subject);
            if (null !== $owner && !$owner->id->equals($user->id)) {
                throw IamException::externalIdentityInUse();
            }

            $user->linkExternalIdentity(ExternalIdentity::GOOGLE, $profile->subject, $this->clock->now());
            $this->users->save($user);
            $this->dispatchEvents($user);

            return GoogleAuthResult::success($pending->intent, null, $pending->redirectTo);
        });
    }

    private function login(OAuthPending $pending, GoogleProfile $profile, Email $email): GoogleAuthResult
    {
        if (null !== $pending->invitationToken) {
            $invitation = $this->invitations->findByTokenHash(SecretToken::hash($pending->invitationToken));
            if (null !== $invitation && !$invitation->email->equals($email)) {
                return GoogleAuthResult::failure($pending->intent, 'invitation_email_mismatch', $pending->redirectTo);
            }
        }

        return $this->transaction->run(function () use ($pending, $profile, $email) {
            $now = $this->clock->now();
            $user = $this->users->findByExternalIdentity(ExternalIdentity::GOOGLE, $profile->subject);

            if (null === $user) {
                $user = $this->users->findByEmail($email);
                if (null !== $user) {
                    // O Google confirmou a posse deste e-mail: vincula e marca o e-mail como verificado.
                    if ($user->claimViaVerifiedExternalIdentity(ExternalIdentity::GOOGLE, $profile->subject, $now)) {
                        $this->sessions->revokeAll($user->id);
                    }
                } else {
                    $user = User::registerWithExternalIdentity(
                        $this->users->nextIdentity(),
                        $email,
                        self::displayName($profile->name, $email),
                        ExternalIdentity::GOOGLE,
                        $profile->subject,
                        $now,
                    );
                }
                $this->users->save($user);
                $this->dispatchEvents($user);
            }

            $session = $this->sessions->issue($user->id);
            $this->dispatcher->dispatch(new UserLoggedIn($user->id, 'google'));

            return GoogleAuthResult::success($pending->intent, $session, $pending->redirectTo);
        });
    }

    /**
     * O nome vindo do Google pode ser vazio, curto ou longo demais para a regra do domínio.
     */
    private static function displayName(string $googleName, Email $email): string
    {
        foreach ([$googleName, explode('@', $email->value)[0]] as $candidate) {
            $candidate = trim((string) preg_replace('/\s+/u', ' ', $candidate));
            if (mb_strlen($candidate) >= 2) {
                return mb_substr($candidate, 0, 120);
            }
        }

        return 'Usuário VitrineIA';
    }
}
