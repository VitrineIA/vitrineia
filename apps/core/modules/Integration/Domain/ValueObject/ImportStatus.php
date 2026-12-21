<?php

declare(strict_types=1);

namespace Modules\Integration\Domain\ValueObject;

enum ImportStatus: string
{
    case Running = 'running';
    case Completed = 'completed';
    case Failed = 'failed';
    case Cancelled = 'cancelled';
}
