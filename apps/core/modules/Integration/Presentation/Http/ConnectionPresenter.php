<?php

declare(strict_types=1);

namespace Modules\Integration\Presentation\Http;

use Modules\Integration\Application\View\ConnectionView;
use Modules\Shared\Presentation\Http\JsonResponder;

final class ConnectionPresenter
{
    /** @return array<string, mixed> */
    public static function present(ConnectionView $view): array
    {
        $connection = $view->connection;

        return [
            'status' => $connection->status->value ?? 'not_connected',
            'failureReason' => $connection?->failureReason?->value,
            'disconnectReason' => $connection?->disconnectReason?->value,
            'externalStore' => null === $connection ? null : [
                'id' => $connection->externalStoreId,
                'name' => $connection->externalStoreName,
                'url' => $connection->externalStoreUrl,
            ],
            'progress' => $view->progress,
            'counts' => $view->counts,
            'connectedAt' => JsonResponder::date($connection?->connectedAt),
            'lastSynchronizedAt' => JsonResponder::date($connection?->lastSynchronizedAt),
        ];
    }
}
