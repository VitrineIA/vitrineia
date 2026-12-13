<?php

declare(strict_types=1);

namespace Modules\Shared\Presentation\Http;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class JsonResponder
{
    /**
     * @param array<string, mixed>|list<mixed> $data
     */
    public static function data(array $data, int $status = Response::HTTP_OK): JsonResponse
    {
        return self::json(['data' => $data], $status);
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function json(array $payload, int $status = Response::HTTP_OK): JsonResponse
    {
        $response = new JsonResponse($payload, $status);
        $response->setEncodingOptions(\JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES | \JSON_PRESERVE_ZERO_FRACTION);

        return $response;
    }

    public static function noContent(): Response
    {
        return new Response(null, Response::HTTP_NO_CONTENT);
    }

    public static function accepted(): Response
    {
        return new Response(null, Response::HTTP_ACCEPTED);
    }

    /**
     * @param array<string, list<string>> $details
     */
    public static function error(string $code, string $message, int $status, array $details = []): JsonResponse
    {
        $error = ['code' => $code, 'message' => $message];
        if ([] !== $details) {
            $error['details'] = $details;
        }

        return self::json(['error' => $error], $status);
    }

    public static function date(?\DateTimeImmutable $date): ?string
    {
        return $date?->setTimezone(new \DateTimeZone('UTC'))->format(\DATE_ATOM);
    }
}
