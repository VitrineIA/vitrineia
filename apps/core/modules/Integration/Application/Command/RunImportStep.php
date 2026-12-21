<?php

declare(strict_types=1);

namespace Modules\Integration\Application\Command;

final readonly class RunImportStep
{
    public function __construct(
        public string $runId,
        public int $step,
    ) {
    }
}
