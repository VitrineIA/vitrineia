<?php

declare(strict_types=1);

namespace Modules\Shared\Domain;

/**
 * Categoria de uma falha de regra de negócio. A camada HTTP traduz para status code.
 */
enum ErrorKind
{
    case Invalid;
    case Unauthenticated;
    case Forbidden;
    case NotFound;
    case Conflict;
    case Gone;
}
