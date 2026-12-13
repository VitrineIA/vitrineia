<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Command;

use Modules\IAM\Application\Port\AccountNotifier;
use Modules\IAM\Application\Port\OneTimeTokens;
use Modules\IAM\Domain\Repository\UserRepository;
use Modules\Shared\Application\CommandHandler;
use Modules\Shared\Application\TransactionManager;
use Modules\Shared\Domain\Email;

/**
 * Sempre termina sem erro: a resposta não revela se o e-mail tem conta.
 */
final readonly class ResendEmailVerificationHandler implements CommandHandler
{
    public function __construct(
        private UserRepository $users,
        private OneTimeTokens $tokens,
        private AccountNotifier $notifier,
        private TransactionManager $transaction,
    ) {
    }

    public function handle(ResendEmailVerification $command): void
    {
        try {
            $email = new Email($command->email);
        } catch (\InvalidArgumentException) {
            return;
        }

        $this->transaction->run(function () use ($email): void {
            $user = $this->users->findByEmail($email);
            if (null === $user || $user->isEmailVerified()) {
                return;
            }
            $token = $this->tokens->issue($user->id, OneTimeTokens::EMAIL_VERIFICATION, new \DateInterval('PT48H'));
            $this->notifier->sendEmailVerification($user->email, $user->name, $token);
        });
    }
}
