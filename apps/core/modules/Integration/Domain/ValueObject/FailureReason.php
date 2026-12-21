<?php

declare(strict_types=1);

namespace Modules\Integration\Domain\ValueObject;

/**
 * Why a connection stopped working. The dashboard turns each one into an instruction for the merchant.
 */
enum FailureReason: string
{
    /** The platform refused the token: the app was removed or lost its permissions. Only reconnecting solves it. */
    case AccessRevoked = 'access_revoked';
    /** The platform suspended API access because the store's plan is overdue. */
    case PaymentRequired = 'payment_required';
    /** The platform stayed unavailable after several attempts. */
    case ProviderUnavailable = 'provider_unavailable';
}
