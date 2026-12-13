<?php

declare(strict_types=1);

namespace Modules\Store\Infrastructure\IntegrationEvent;

/**
 * Evento público do contexto Store. Só tipos primitivos: outros contextos não conhecem o domínio de Store.
 */
final readonly class StoreCreatedIntegrationEvent
{
    public function __construct(
        public string $storeId,
        public string $name,
        public string $createdBy,
    ) {
    }
}
