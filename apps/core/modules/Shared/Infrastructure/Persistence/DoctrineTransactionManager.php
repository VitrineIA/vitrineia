<?php

declare(strict_types=1);

namespace Modules\Shared\Infrastructure\Persistence;

use Doctrine\ORM\EntityManagerInterface;
use Modules\Shared\Application\TransactionManager;

/**
 * Transação do caso de uso. Repositórios fazem flush no save(); aqui só abrimos, confirmamos ou desfazemos.
 *
 * No rollback o EntityManager é limpo: as entidades em memória refletem escritas que o banco desfez
 * e não podem ser reaproveitadas (nem nesta requisição, nem na próxima no Swoole).
 */
final readonly class DoctrineTransactionManager implements TransactionManager
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function run(callable $callback): mixed
    {
        $connection = $this->entityManager->getConnection();
        if ($connection->isTransactionActive()) {
            return $callback();
        }

        $connection->beginTransaction();
        try {
            $result = $callback();
            $connection->commit();

            return $result;
        } catch (\Throwable $exception) {
            if ($connection->isTransactionActive()) {
                $connection->rollBack();
            }
            $this->entityManager->clear();

            throw $exception;
        }
    }
}
