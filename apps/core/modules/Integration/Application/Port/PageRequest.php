<?php

declare(strict_types=1);

namespace Modules\Integration\Application\Port;

use Modules\Integration\Domain\ImportRun;
use Modules\Integration\Domain\ValueObject\ImportMode;
use Modules\Integration\Domain\ValueObject\ImportStage;

final readonly class PageRequest
{
    public function __construct(
        public ImportStage $stage,
        public ImportMode $mode,
        public \DateTimeImmutable $windowStart,
        public \DateTimeImmutable $windowEnd,
        public int $page,
    ) {
    }

    public static function from(ImportRun $run): self
    {
        return new self($run->stage, $run->mode, $run->windowStart, $run->windowEnd, $run->page);
    }
}
