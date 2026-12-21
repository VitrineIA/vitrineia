<?php

declare(strict_types=1);

namespace Modules\Integration\Application\Port;

use Modules\Integration\Application\View\DataRequestView;
use Modules\Shared\Domain\StoreId;

/** Requests from consumers for a copy of their data. The merchant is the one who answers them. */
interface DataRequests
{
    /** Repeated notices of the same request are ignored. */
    public function register(StoreId $storeId, string $externalRequestId, string $customerId): void;

    /** @return list<DataRequestView> */
    public function list(StoreId $storeId): array;

    /** @return array<string, mixed>|null everything we hold about the customer */
    public function export(StoreId $storeId, string $requestId): ?array;
}
