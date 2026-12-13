<?php

declare(strict_types=1);

namespace Modules\Shared\Application;

interface CommandBus
{
    public function dispatch(object $command): mixed;
}
