<?php

declare(strict_types=1);

namespace Modules\Shared\Presentation\Http;

use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final readonly class HealthAction
{
    public function __construct(private Connection $connection)
    {
    }

    #[Route('/health', name: 'health', methods: ['GET'])]
    public function __invoke(): JsonResponse
    {
        try {
            $this->connection->executeQuery('SELECT 1');
            $database = 'ok';
        } catch (\Throwable) {
            $database = 'unavailable';
        }

        $runtime = str_contains((string) ($_SERVER['APP_RUNTIME'] ?? ''), 'Swoole') && \extension_loaded('swoole') ? 'swoole' : \PHP_SAPI;

        return JsonResponder::json(
            ['status' => 'ok' === $database ? 'ok' : 'degraded', 'database' => $database, 'runtime' => $runtime],
            'ok' === $database ? 200 : 503,
        );
    }
}
