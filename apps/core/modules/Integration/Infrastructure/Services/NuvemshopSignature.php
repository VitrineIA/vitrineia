<?php

declare(strict_types=1);

namespace Modules\Integration\Infrastructure\Services;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class NuvemshopSignature
{
    public const string HEADER = 'x-linkedstore-hmac-sha256';

    public function __construct(#[Autowire('%env(NUVEMSHOP_CLIENT_SECRET)%')] #[\SensitiveParameter] private string $clientSecret)
    {
    }

    public function matches(string $body, ?string $signature): bool
    {
        return '' !== $this->clientSecret && null !== $signature && hash_equals(hash_hmac('sha256', $body, $this->clientSecret), $signature);
    }
}
