<?php

declare(strict_types=1);

namespace Modules\Integration\Application\Query;

use Modules\Integration\Application\Port\CommerceMirror;
use Modules\Integration\Application\View\ConnectionView;
use Modules\Integration\Domain\Repository\ImportRunRepository;
use Modules\Integration\Domain\Repository\StoreConnectionRepository;
use Modules\Integration\Domain\ValueObject\ConnectionStatus;
use Modules\Shared\Application\QueryHandler;
use Modules\Shared\Domain\StoreId;

final readonly class GetConnectionHandler implements QueryHandler
{
    public function __construct(
        private StoreConnectionRepository $connections,
        private ImportRunRepository $runs,
        private CommerceMirror $mirror,
    ) {
    }

    public function handle(GetConnection $query): ConnectionView
    {
        $storeId = StoreId::fromString($query->storeId);
        $connection = $this->connections->findByStore($storeId);
        if (null === $connection) {
            return new ConnectionView(null, null, ['customers' => 0, 'products' => 0, 'orders' => 0]);
        }

        $importing = \in_array($connection->status, [ConnectionStatus::Connected, ConnectionStatus::Importing], true);

        return new ConnectionView(
            $connection,
            $importing ? $this->runs->findLatest($connection->id)?->progress() ?? 0 : null,
            $this->mirror->counts($storeId),
        );
    }
}
