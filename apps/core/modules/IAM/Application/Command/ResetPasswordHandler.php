<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Command;

use Modules\IAM\Application\Port\OneTimeTokens;
use Modules\IAM\Application\Port\SessionTokens;
use Modules\IAM\Domain\Exception\IamException;
use Modules\IAM\Domain\Repository\UserRepository;
use Modules\IAM\Domain\Service\PasswordHasher;
use Modules\Shared\Application\CommandHandler;
use Modules\Shared\Application\EventDispatcher;
use Modules\Shared\Application\EventDispatchingHandler;
use Modules\Shared\Application\TransactionManager;
use Modules\Shared\Domain\Clock;

final class ResetPasswordHandler extends EventDispatchingHandler implements CommandHandler
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly OneTimeTokens $tokens,
        private readonly PasswordHasher $hasher,
        private readonly SessionTokens $sessions,
        private readonly TransactionManager $transaction,
        private readonly Clock $clock,
        EventDispatcher $dispatcher,
    ) {
        parent::__construct($dispatcher);
    }

    public function handle(ResetPassword $command): void
    {
        $this->transaction->run(function () use ($command): void {
            $userId = $this->tokens->consume(OneTimeTokens::PASSWORD_RESET, $command->token)
                ?? throw IamException::invalidToken();
            $user = $this->users->findById($userId) ?? throw IamException::invalidToken();

            $now = $this->clock->now();
            $user->changePassword($this->hasher->hash($command->password), $now, viaReset: true);
            $user->verifyEmail($now); // o link chegou no e-mail: posse comprovada
            $this->users->save($user);
            $this->sessions->revokeAll($user->id);
            $this->dispatchEvents($user);
        });
    }
}
