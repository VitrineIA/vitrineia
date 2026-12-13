<?php

declare(strict_types=1);

namespace Modules\Shared\Infrastructure\Http;

use Modules\Shared\Application\RequestContext;
use Symfony\Component\HttpFoundation\RequestStack;

final readonly class HttpRequestContext implements RequestContext
{
    public function __construct(private RequestStack $requestStack)
    {
    }

    public function ip(): ?string
    {
        return $this->requestStack->getMainRequest()?->getClientIp();
    }

    public function userAgent(): ?string
    {
        $userAgent = $this->requestStack->getMainRequest()?->headers->get('User-Agent');

        return null === $userAgent ? null : mb_substr($userAgent, 0, 255);
    }
}
