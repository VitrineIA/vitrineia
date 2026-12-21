<?php

declare(strict_types=1);

namespace Modules\Integration\Domain\Repository;

use Modules\Integration\Domain\ImportRun;
use Modules\Integration\Domain\ValueObject\ConnectionId;
use Modules\Integration\Domain\ValueObject\ImportRunId;

interface ImportRunRepository
{
    public function nextIdentity(): ImportRunId;

    public function save(ImportRun $run): void;

    public function findById(ImportRunId $id): ?ImportRun;

    /** Reloads the run and locks it until the end of the transaction. */
    public function lock(ImportRunId $id): ?ImportRun;

    public function findLatest(ConnectionId $connectionId): ?ImportRun;
}
