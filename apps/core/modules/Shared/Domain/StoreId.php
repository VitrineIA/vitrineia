<?php

declare(strict_types=1);

namespace Modules\Shared\Domain;

/**
 * Identidade do tenant. Faz parte do Shared Kernel porque todos os contextos são particionados por loja.
 */
final class StoreId extends Identity
{
}
