<?php

declare(strict_types=1);

namespace Modules\Integration\Domain\ValueObject;

enum ImportMode: string
{
    /** Everything the store has, by creation date. */
    case Initial = 'initial';
    /** What changed since the last synchronization, by update date. */
    case Reconciliation = 'reconciliation';
}
