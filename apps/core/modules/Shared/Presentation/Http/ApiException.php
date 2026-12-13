<?php

declare(strict_types=1);

namespace Modules\Shared\Presentation\Http;

/**
 * Erro gerado na camada HTTP (validação, autenticação, rate limit), já com código e status.
 */
final class ApiException extends \RuntimeException
{
    /**
     * @param array<string, list<string>> $details
     */
    public function __construct(
        public readonly string $errorCode,
        string $message,
        public readonly int $status,
        public readonly array $details = [],
    ) {
        parent::__construct($message);
    }

    /**
     * @param array<string, list<string>> $details
     */
    public static function validation(array $details): self
    {
        return new self('validation_failed', 'Os dados enviados são inválidos.', 422, $details);
    }

    public static function unauthenticated(string $message = 'Autenticação necessária.'): self
    {
        return new self('unauthenticated', $message, 401);
    }

    public static function forbidden(string $message = 'Você não tem permissão para esta ação.'): self
    {
        return new self('forbidden', $message, 403);
    }

    public static function notFound(string $message = 'Recurso não encontrado.'): self
    {
        return new self('not_found', $message, 404);
    }

    public static function tooManyRequests(): self
    {
        return new self('too_many_requests', 'Muitas tentativas. Aguarde um pouco e tente novamente.', 429);
    }
}
