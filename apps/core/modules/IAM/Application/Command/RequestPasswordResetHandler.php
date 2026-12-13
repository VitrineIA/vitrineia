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
 * Também serve para quem entrou só com Google definir uma senha.
 */
final readonly class RequestPasswordResetHandler implements CommandHandler
{
    public function __construct(
        private UserRepository $users,
        private OneTimeTokens $tokens,
        private AccountNotifier $notifier,
        private TransactionManager $transaction,
    ) {
    }

    public function handle(RequestPasswordReset $command): void
    {
        try {
            $email = new Email($command->email);
        } catch (\InvalidArgumentException) {
            return;
        }

        $this->transaction->run(function () use ($email): void {
            $user = $this->users->findByEmail($email);
            if (null === $user) {
                return;
            }
            $token = $this->tokens->issue($user->id, OneTimeTokens::PASSWORD_RESET, new \DateInterval('PT1H'));
            $this->notifier->sendPasswordReset($user->email, $user->name, $token);
        });
    }
}
