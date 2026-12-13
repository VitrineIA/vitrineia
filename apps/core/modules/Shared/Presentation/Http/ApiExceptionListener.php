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
        $exception = $event->getThrowable();

        $response = match (true) {
            $exception instanceof ApiException => JsonResponder::error($exception->errorCode, $exception->getMessage(), $exception->status, $exception->details),
            $exception instanceof DomainException => JsonResponder::error($exception->errorCode(), $exception->getMessage(), self::statusFor($exception->kind())),
            $exception instanceof AuthenticationException => JsonResponder::error('unauthenticated', 'Autenticação necessária.', 401),
            $exception instanceof AccessDeniedException => JsonResponder::error('forbidden', 'Você não tem permissão para esta ação.', 403),
            $exception instanceof HttpExceptionInterface => JsonResponder::error(
                self::codeForStatus($exception->getStatusCode()),
                $exception->getStatusCode() < 500 ? ($exception->getMessage() ?: 'Requisição inválida.') : 'Erro interno.',
                $exception->getStatusCode(),
            ),
            default => null,
        };

        if (null === $response) {
            $this->logger->error('Unhandled exception', ['exception' => $exception]);
            $response = JsonResponder::error(
                'internal_error',
                $this->debug ? $exception::class.': '.$exception->getMessage() : 'Erro interno. Tente novamente.',
                500,
            );
        }

        if ($exception instanceof HttpExceptionInterface) {
            $response->headers->add($exception->getHeaders());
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
