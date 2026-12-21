<?php

declare(strict_types=1);

namespace Modules\Integration\Application\Port;

use Modules\Integration\Domain\ValueObject\ImportRunId;
use Modules\Shared\Domain\StoreId;

/** Background work. Messages are committed together with the use case's transaction. */
interface IntegrationQueue
{
    public function importStep(ImportRunId $runId, int $step, int $delayMilliseconds = 0): void;

    public function synchronize(StoreId $storeId): void;
}
