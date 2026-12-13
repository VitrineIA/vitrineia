<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Command;

use Modules\IAM\Application\Port\AccountNotifier;
use Modules\IAM\Application\Port\OneTimeTokens;
use Modules\IAM\Application\Support\SecretToken;
use Modules\IAM\Application\View\UserView;
use Modules\IAM\Domain\Exception\IamException;
use Modules\IAM\Domain\Repository\InvitationRepository;
use Modules\IAM\Domain\Repository\UserRepository;
use Modules\IAM\Domain\Service\PasswordHasher;
use Modules\IAM\Domain\User;
use Modules\Shared\Application\CommandHandler;
use Modules\Shared\Application\EventDispatcher;
use Modules\Shared\Application\EventDispatchingHandler;
use Modules\Shared\Application\TransactionManager;
use Modules\Shared\Domain\Clock;
use Modules\Shared\Domain\Email;

final class RegisterUserHandler extends EventDispatchingHandler implements CommandHandler
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly InvitationRepository $invitations,
        private readonly PasswordHasher $hasher,
        private readonly OneTimeTokens $tokens,
        private readonly AccountNotifier $notifier,
        private readonly TransactionManager $transaction,
        private readonly Clock $clock,
        EventDispatcher $dispatcher,
    ) {
        parent::__construct($dispatcher);
    }

    public function handle(RegisterUser $command): UserView
    {
        $email = new Email($command->email);
        $now = $this->clock->now();

        return $this->transaction->run(function () use ($command, $email, $now) {
            if (null !== $this->users->findByEmail($email)) {
                throw IamException::emailTaken();
            }

            // Quem chega por um convite enviado para este e-mail já comprovou a posse dele.
            $invitedEmailMatches = false;
            if (null !== $command->invitationToken && '' !== $command->invitationToken) {
                $invitation = $this->invitations->findByTokenHash(SecretToken::hash($command->invitationToken));
                $invitedEmailMatches = null !== $invitation
                    && $invitation->isPendingAt($now)
                    && $invitation->email->equals($email);
            }

            $user = User::register(
                $this->users->nextIdentity(),
                $email,
                $command->name,
                $this->hasher->hash($command->password),
                $now,
                $invitedEmailMatches,
            );
            $this->users->save($user);
            $this->dispatchEvents($user);

            if (!$user->isEmailVerified()) {
                $token = $this->tokens->issue($user->id, OneTimeTokens::EMAIL_VERIFICATION, new \DateInterval('PT48H'));
                $this->notifier->sendEmailVerification($user->email, $user->name, $token);
            }

            return UserView::from($user);
        });
    }
}
