<?php

declare(strict_types=1);

namespace Modules\Integration\Domain\ValueObject;

/**
 * Stages of an import run, in execution order. Webhooks come first so that changes made during the import are not lost.
 */
enum ImportStage: string
{
    case Webhooks = 'webhooks';
    case Customers = 'customers';
    case Products = 'products';
    case Orders = 'orders';

    public function next(): ?self
    {
        return match ($this) {
            self::Webhooks => self::Customers,
            self::Customers => self::Products,
            self::Products => self::Orders,
            self::Orders => null,
        };
    }
}
