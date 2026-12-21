<?php

declare(strict_types=1);

namespace Modules\Integration\Application\Port;

use Modules\Integration\Domain\ValueObject\ExternalStore;

/**
 * The e-commerce platform (Nuvemshop). Every method that calls the network may throw PlatformFailure.
 */
interface EcommercePlatform
{
    public function authorizationUrl(string $state): string;

    public function exchangeCode(string $code): AccessGrant;

    public function fetchStore(PlatformAccess $access): ExternalStore;

    /** Creates the webhooks that are missing. Safe to repeat. */
    public function ensureWebhooks(PlatformAccess $access): void;

    public function fetchPage(PlatformAccess $access, PageRequest $request): ResourcePage;

    /** Null when the platform no longer has the customer. */
    public function fetchCustomer(PlatformAccess $access, string $externalId): ?CustomerSnapshot;

    public function fetchOrder(PlatformAccess $access, string $externalId): ?OrderSnapshot;
}
