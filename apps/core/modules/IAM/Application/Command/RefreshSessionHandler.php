<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Command;

use Modules\IAM\Application\Port\IssuedSession;
use Modules\IAM\Application\Port\SessionTokens;
use Modules\Shared\Application\CommandHandler;
use Modules\Shared\Application\TransactionManager;

final readonly class RefreshSessionHandler implements CommandHandler
{
    public function __construct(
        private SessionTokens $sessions,
        private TransactionManager $transaction,
    ) {
    }

    public function handle(RefreshSession $command): ?IssuedSession
    {
        return $this->transaction->run(fn () => $this->sessions->rotate($command->refreshToken));
    }
}
