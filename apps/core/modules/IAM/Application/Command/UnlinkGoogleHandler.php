<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Command;

use Modules\IAM\Domain\Exception\IamException;
use Modules\IAM\Domain\Repository\UserRepository;
use Modules\IAM\Domain\ValueObject\ExternalIdentity;
use Modules\IAM\Domain\ValueObject\UserId;
use Modules\Shared\Application\CommandHandler;
use Modules\Shared\Application\EventDispatcher;
use Modules\Shared\Application\EventDispatchingHandler;
use Modules\Shared\Application\TransactionManager;
use Modules\Shared\Domain\Clock;

final class UnlinkGoogleHandler extends EventDispatchingHandler implements CommandHandler
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly TransactionManager $transaction,
        private readonly Clock $clock,
        EventDispatcher $dispatcher,
    ) {
        parent::__construct($dispatcher);
    }

    public function handle(UnlinkGoogle $command): void
    {
        $this->transaction->run(function () use ($command): void {
            $user = $this->users->findById(UserId::fromString($command->userId)) ?? throw IamException::userNotFound();
            $user->unlinkExternalIdentity(ExternalIdentity::GOOGLE, $this->clock->now());
            $this->users->save($user);
            $this->dispatchEvents($user);
        });
    }
}
