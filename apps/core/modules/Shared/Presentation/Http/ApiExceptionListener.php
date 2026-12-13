<?php

declare(strict_types=1);

namespace Modules\Shared\Presentation\Http;

use Modules\Shared\Domain\DomainException;
use Modules\Shared\Domain\ErrorKind;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\Exception\AuthenticationException;

/**
 * Converte qualquer exceção numa resposta JSON no formato `{"error": {code, message, details?}}`.
 */
#[AsEventListener(event: KernelEvents::EXCEPTION, priority: -10)]
final readonly class ApiExceptionListener
{
    public function __construct(
        private LoggerInterface $logger,
        #[Autowire('%kernel.debug%')] private bool $debug,
    ) {
    }

    public function __invoke(ExceptionEvent $event): void
    {
        $e = $event->getThrowable();

        $response = match (true) {
            $e instanceof ApiException => JsonResponder::error($e->errorCode, $e->getMessage(), $e->status, $e->details),
            $e instanceof DomainException => JsonResponder::error($e->errorCode(), $e->getMessage(), self::statusFor($e->kind())),
            $e instanceof AuthenticationException => JsonResponder::error('unauthenticated', 'Autenticação necessária.', 401),
            $e instanceof AccessDeniedException => JsonResponder::error('forbidden', 'Você não tem permissão para esta ação.', 403),
            $e instanceof HttpExceptionInterface => JsonResponder::error(
                self::codeForStatus($e->getStatusCode()),
                $e->getStatusCode() < 500 ? ($e->getMessage() ?: 'Requisição inválida.') : 'Erro interno.',
                $e->getStatusCode(),
            ),
            default => null,
        };

        if (null === $response) {
            $this->logger->error('Unhandled exception', ['exception' => $e]);
            $response = JsonResponder::error(
                'internal_error',
                $this->debug ? $e::class.': '.$e->getMessage() : 'Erro interno. Tente novamente.',
                500,
            );
        }

        if ($e instanceof HttpExceptionInterface) {
            $response->headers->add($e->getHeaders());
        }

        $event->setResponse($response);
    }

    public static function statusFor(ErrorKind $kind): int
    {
        return match ($kind) {
            ErrorKind::Invalid => 400,
            ErrorKind::Unauthenticated => 401,
            ErrorKind::Forbidden => 403,
            ErrorKind::NotFound => 404,
            ErrorKind::Conflict => 409,
            ErrorKind::Gone => 410,
        };
    }

    private static function codeForStatus(int $status): string
    {
        return match ($status) {
            400 => 'bad_request',
            401 => 'unauthenticated',
            403 => 'forbidden',
            404 => 'not_found',
            405 => 'method_not_allowed',
            415 => 'unsupported_media_type',
            429 => 'too_many_requests',
            default => $status >= 500 ? 'internal_error' : 'bad_request',
        };
    }
}
