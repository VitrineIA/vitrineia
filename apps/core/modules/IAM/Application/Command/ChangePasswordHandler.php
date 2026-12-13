<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Command;

use Modules\IAM\Application\Port\SessionTokens;
use Modules\IAM\Domain\Exception\IamException;
use Modules\IAM\Domain\Repository\UserRepository;
use Modules\IAM\Domain\Service\PasswordHasher;
use Modules\IAM\Domain\ValueObject\UserId;
use Modules\Shared\Application\CommandHandler;
use Modules\Shared\Application\EventDispatcher;
use Modules\Shared\Application\EventDispatchingHandler;
use Modules\Shared\Application\TransactionManager;
use Modules\Shared\Domain\Clock;

/**
 * Troca a senha (exige a atual) ou define a primeira senha de quem entrou só com Google.
 * Encerra as outras sessões, mantendo a atual.
 */
final class ChangePasswordHandler extends EventDispatchingHandler implements CommandHandler
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly PasswordHasher $hasher,
        private readonly SessionTokens $sessions,
        private readonly TransactionManager $transaction,
        private readonly Clock $clock,
        EventDispatcher $dispatcher,
    ) {
        parent::__construct($dispatcher);
    }

    public function handle(ChangePassword $command): void
    {
        $this->transaction->run(function () use ($command): void {
            $user = $this->users->findById(UserId::fromString($command->userId)) ?? throw IamException::userNotFound();

            if (null !== $user->password
                && !$this->hasher->verify($user->password, (string) $command->currentPassword)) {
                throw IamException::invalidCredentials();
            }

            $user->changePassword($this->hasher->hash($command->newPassword), $this->clock->now());
            $this->users->save($user);
            $this->sessions->revokeAll($user->id, $command->keepRefreshToken);
            $this->dispatchEvents($user);
        });
    }
}
