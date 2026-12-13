<?php

declare(strict_types=1);

namespace Modules\Shared\Application;

interface QueryBus
{
    public function ask(object $query): mixed;
}
