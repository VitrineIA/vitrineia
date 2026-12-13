<?php

declare(strict_types=1);

namespace Modules\Shared\Infrastructure\Tenancy;

use Modules\Shared\Domain\StoreId;
use Symfony\Contracts\Service\ResetInterface;

/**
 * Loja ativa da requisição atual. Preenchido depois que o acesso à loja foi verificado.
 * Resetado entre requisições: em Swoole o mesmo objeto atende muitas requisições.
 */
final class TenantContext implements ResetInterface
{
    private ?StoreId $storeId = null;

    public function set(StoreId $storeId): void
    {
        $this->storeId = $storeId;
    }

    public function storeId(): ?StoreId
    {
        return $this->storeId;
    }

    public function require(): StoreId
    {
        return $this->storeId ?? throw new \LogicException('No tenant resolved for this request.');
    }

    public function reset(): void
    {
        $this->storeId = null;
    }
}
