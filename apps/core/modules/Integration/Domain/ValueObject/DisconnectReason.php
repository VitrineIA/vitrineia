<?php

declare(strict_types=1);

namespace Modules\Integration\Domain\ValueObject;

enum DisconnectReason: string
{
    case Merchant = 'merchant';
    case Uninstalled = 'uninstalled';
}
