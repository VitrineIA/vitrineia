<?php

declare(strict_types=1);

namespace Modules\Shared\Presentation\Security;

/**
 * Marca uma action de loja (`/api/stores/{storeId}/...`) com a permissão exigida.
 * O acesso à loja (membership ativa) e a permissão são verificados antes do controller.
 */
#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::TARGET_METHOD)]
final readonly class RequiresPermission
{
    public function __construct(public string $permission)
    {
    }
}
