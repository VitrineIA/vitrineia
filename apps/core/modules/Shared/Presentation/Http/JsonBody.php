<?php

declare(strict_types=1);

namespace Modules\Shared\Presentation\Http;

use Symfony\Component\HttpFoundation\Request;

final class JsonBody
{
    /**
     * @return array<string, mixed>
     */
    public static function from(Request $request): array
    {
        $content = trim($request->getContent());
        if ('' === $content) {
            return [];
        }

        try {
            $data = json_decode($content, true, 32, \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new ApiException('bad_request', 'JSON inválido.', 400);
        }

        if (!\is_array($data) || array_is_list($data) && [] !== $data) {
            throw new ApiException('bad_request', 'O corpo deve ser um objeto JSON.', 400);
        }

        /* @var array<string, mixed> $data */
        return $data;
    }
}
