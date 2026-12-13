<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Command;

use Modules\IAM\Application\Port\IssuedSession;
use Modules\IAM\Application\Port\SessionTokens;
use Modules\IAM\Domain\Event\LoginFailed;
use Modules\IAM\Domain\Event\UserLoggedIn;
use Modules\IAM\Domain\Exception\IamException;
use Modules\IAM\Domain\Repository\UserRepository;
use Modules\IAM\Domain\Service\PasswordHasher;
use Modules\Shared\Application\CommandHandler;
use Modules\Shared\Application\EventDispatcher;
use Modules\Shared\Domain\Email;

final readonly class LoginHandler implements CommandHandler
{
    public function __construct(
        private UserRepository $users,
        private PasswordHasher $hasher,
        private SessionTokens $sessions,
        private EventDispatcher $dispatcher,
    ) {
    }

    public function handle(Login $command): IssuedSession
    {
        try {
            $email = new Email($command->email);
        } catch (\InvalidArgumentException) {
            throw IamException::invalidCredentials();
        }

        $user = $this->users->findByEmail($email);
        if (null === $user || null === $user->password || !$this->hasher->verify($user->password, $command->password)) {
            // Sem transação de propósito: a falha precisa ficar registrada na auditoria.
            $this->dispatcher->dispatch(new LoginFailed($email->value, $user?->id));
            throw IamException::invalidCredentials();
        }

        $session = $this->sessions->issue($user->id);
        $this->dispatcher->dispatch(new UserLoggedIn($user->id, 'password'));

        return $session;
    }
}
