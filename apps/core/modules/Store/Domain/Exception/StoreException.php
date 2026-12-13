<?php

declare(strict_types=1);

namespace Modules\Store\Domain\Exception;

use Modules\Shared\Domain\DomainException;
use Modules\Shared\Domain\ErrorKind;

final class StoreException extends DomainException
{
    private function __construct(private readonly string $code_, string $message, private readonly ErrorKind $kind)
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return $this->code_;
    }

    public function kind(): ErrorKind
    {
        return $this->kind;
    }

    public static function invalidName(): self
    {
        return new self('validation_failed', 'O nome da loja deve ter entre 2 e 120 caracteres.', ErrorKind::Invalid);
    }

    public static function notFound(): self
    {
        return new self('not_found', 'Loja não encontrada.', ErrorKind::NotFound);
    }

    public static function ownerEmailNotVerified(): self
    {
        return new self('email_not_verified', 'Confirme seu e-mail antes de criar uma loja.', ErrorKind::Forbidden);
    }
}
