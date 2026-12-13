<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Command;

use Modules\IAM\Application\Port\SessionTokens;
use Modules\IAM\Domain\ValueObject\UserId;
use Modules\Shared\Application\CommandHandler;

final readonly class LogoutHandler implements CommandHandler
{
    public function __construct(private SessionTokens $sessions)
    {
    }

    public function handle(Logout $command): void
    {
        if ($command->allDevices && null !== $command->userId) {
            $this->sessions->revokeAll(UserId::fromString($command->userId));

            return;
        }
        if (null !== $command->refreshToken && '' !== $command->refreshToken) {
            $this->sessions->revoke($command->refreshToken);
        }
    }
}
