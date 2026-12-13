<?php

declare(strict_types=1);

namespace Modules\IAM\Presentation\Http;

use Modules\Shared\Presentation\Http\ApiException;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

final class RateLimit
{
    public static function consume(RateLimiterFactoryInterface $factory, string $key): void
    {
        if (!$factory->create(mb_strtolower($key))->consume()->isAccepted()) {
            throw ApiException::tooManyRequests();
        }
    }
}
