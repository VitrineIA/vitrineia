<?php

declare(strict_types=1);

namespace Modules\Shared\Domain;

interface Clock
{
    public function now(): \DateTimeImmutable;
}
