<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Command;

use Modules\IAM\Application\Port\OneTimeTokens;
use Modules\IAM\Domain\Exception\IamException;
use Modules\IAM\Domain\Repository\UserRepository;
use Modules\Shared\Application\CommandHandler;
use Modules\Shared\Application\EventDispatcher;
use Modules\Shared\Application\EventDispatchingHandler;
use Modules\Shared\Application\TransactionManager;
use Modules\Shared\Domain\Clock;

final class VerifyEmailHandler extends EventDispatchingHandler implements CommandHandler
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly OneTimeTokens $tokens,
        private readonly TransactionManager $transaction,
        private readonly Clock $clock,
        EventDispatcher $dispatcher,
    ) {
        parent::__construct($dispatcher);
    }

    public function handle(VerifyEmail $command): void
    {
        $this->transaction->run(function () use ($command): void {
            $userId = $this->tokens->consume(OneTimeTokens::EMAIL_VERIFICATION, $command->token)
                ?? throw IamException::invalidToken();
            $user = $this->users->findById($userId) ?? throw IamException::invalidToken();

            $user->verifyEmail($this->clock->now());
            $this->users->save($user);
            $this->dispatchEvents($user);
        });
    }
}
