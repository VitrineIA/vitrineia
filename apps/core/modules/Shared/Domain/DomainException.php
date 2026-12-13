<?php

declare(strict_types=1);

namespace Modules\Shared\Domain;

/**
 * Violação de regra de negócio, com um código estável exposto como `error.code` pela API.
 */
abstract class DomainException extends \DomainException
{
    abstract public function errorCode(): string;

    abstract public function kind(): ErrorKind;
}
