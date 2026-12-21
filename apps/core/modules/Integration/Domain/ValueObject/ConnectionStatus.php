<?php

declare(strict_types=1);

namespace Modules\Integration\Domain\ValueObject;

enum ConnectionStatus: string
{
    case Connected = 'connected';
    case Importing = 'importing';
    case Synchronized = 'synchronized';
    case Failed = 'failed';
    case Disconnected = 'disconnected';
}
