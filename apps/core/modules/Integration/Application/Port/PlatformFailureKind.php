<?php

declare(strict_types=1);

namespace Modules\Integration\Application\Port;

enum PlatformFailureKind
{
    case AccessRefused;
    case PaymentRequired;
    case RateLimited;
    case TooManyResults;
    case Rejected;
    case Unavailable;
}
