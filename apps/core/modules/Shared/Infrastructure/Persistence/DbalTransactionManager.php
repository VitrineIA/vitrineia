<?php

declare(strict_types=1);

namespace Modules\Shared\Infrastructure\Persistence;

use Doctrine\DBAL\Connection;
use Modules\Shared\Application\TransactionManager;

final readonly class DbalTransactionManager implements TransactionManager
{
    public function __construct(private Connection $connection)
    {
    }

    public function run(callable $callback): mixed
    {
        if ($this->connection->isTransactionActive()) {
            return $callback();
        }

        return $this->connection->transactional(static fn () => $callback());
    }
}
