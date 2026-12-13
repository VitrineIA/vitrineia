<?php

declare(strict_types=1);

namespace Modules\Shared\Application;

/**
 * Dados da requisição atual úteis para auditoria (IP e user agent). Vazio fora de HTTP.
 */
interface RequestContext
{
    public function ip(): ?string;

    public function userAgent(): ?string;
}
