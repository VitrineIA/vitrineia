<?php

declare(strict_types=1);

namespace Modules\Shared\Infrastructure\Persistence;

use Doctrine\DBAL\Connection;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Contracts\Service\ResetInterface;

/**
 * Em processos persistentes (Swoole) a conexão pode cair entre requisições.
 * No início de cada requisição principal: desfaz transação pendente e reconecta se a conexão caiu.
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 4096)]
final class ConnectionGuard implements ResetInterface
{
    public function __construct(
        private readonly Connection $connection,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        if (!$event->isMainRequest() || !$this->connection->isConnected()) {
            return;
        }

        $this->reset();

        try {
            $this->connection->executeQuery('SELECT 1');
        } catch (\Throwable $exception) {
            $this->logger->warning('Database connection lost, reconnecting.', ['exception' => $exception]);
            $this->connection->close();
        }
    }

    public function reset(): void
    {
        while ($this->connection->isTransactionActive()) {
            $this->logger->error('Transaction left open at the end of a request; rolling back.');
            $this->connection->rollBack();
        }
    }
}
