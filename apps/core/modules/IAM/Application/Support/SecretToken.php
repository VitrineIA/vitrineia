<?php

declare(strict_types=1);

namespace Modules\IAM\Application\Support;

final class SecretToken
{
    /** Token aleatório seguro para URL (256 bits). */
    public static function generate(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    }

    public static function hash(string $plain): string
    {
        return hash('sha256', $plain);
    }
}
