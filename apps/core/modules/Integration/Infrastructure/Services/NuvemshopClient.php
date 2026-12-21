<?php

declare(strict_types=1);

namespace Modules\Integration\Infrastructure\Services;

use Modules\Integration\Application\Port\AccessGrant;
use Modules\Integration\Application\Port\CustomerSnapshot;
use Modules\Integration\Application\Port\EcommercePlatform;
use Modules\Integration\Application\Port\OrderLine;
use Modules\Integration\Application\Port\OrderSnapshot;
use Modules\Integration\Application\Port\PageRequest;
use Modules\Integration\Application\Port\PlatformAccess;
use Modules\Integration\Application\Port\PlatformFailure;
use Modules\Integration\Application\Port\PlatformFailureKind;
use Modules\Integration\Application\Port\ProductSnapshot;
use Modules\Integration\Application\Port\ResourcePage;
use Modules\Integration\Domain\Exception\IntegrationException;
use Modules\Integration\Domain\ImportRun;
use Modules\Integration\Domain\ValueObject\ExternalStore;
use Modules\Integration\Domain\ValueObject\ImportMode;
use Modules\Integration\Domain\ValueObject\ImportStage;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * Nuvemshop API 2025-03. The platform answers in snake_case; nothing outside this class sees its format.
 */
final readonly class NuvemshopClient implements EcommercePlatform
{
    private const string AUTHORIZATION_URL = 'https://www.nuvemshop.com.br/apps';
    private const string API_URL = 'https://api.nuvemshop.com.br/2025-03';
    /** Required by the platform: without it, every call returns 400. */
    private const string USER_AGENT = 'VitrineIA (https://vitrineia.app)';
    private const int PAGE_SIZE = 200;
    /** Below this many calls left in the bucket, slow down to its refill rate (2 per second). */
    private const int RATE_LIMIT_RESERVE = 10;
    private const array WEBHOOK_EVENTS = [
        'app/uninstalled', 'app/suspended', 'app/resumed',
        'customer/created', 'customer/updated', 'customer/deleted',
        'order/created', 'order/updated', 'order/paid', 'order/cancelled',
    ];
    /** Only the fields we use, so that data we do not need never reaches us. */
    private const array FIELDS = [
        'customers' => 'id,name,email,phone,default_address,created_at,updated_at',
        'products' => 'id,name,created_at,updated_at',
        'orders' => 'id,number,customer,products,total,currency,status,payment_status,paid_at,cancelled_at,created_at,updated_at',
    ];

    public function __construct(
        private HttpClientInterface $http,
        #[Autowire('%env(NUVEMSHOP_APP_ID)%')] private string $applicationId,
        #[Autowire('%env(NUVEMSHOP_CLIENT_SECRET)%')] #[\SensitiveParameter] private string $clientSecret,
        #[Autowire('%env(API_URL)%')] private string $apiUrl,
        private LoggerInterface $logger,
    ) {
    }

    public function authorizationUrl(string $state): string
    {
        if ('' === $this->applicationId || '' === $this->clientSecret) {
            throw IntegrationException::notConfigured();
        }

        return self::AUTHORIZATION_URL.'/'.rawurlencode($this->applicationId).'/authorize?'.http_build_query(['state' => $state]);
    }

    public function exchangeCode(string $code): AccessGrant
    {
        $response = $this->send('POST', self::AUTHORIZATION_URL.'/authorize/token', ['json' => [
            'client_id' => $this->applicationId,
            'client_secret' => $this->clientSecret,
            'grant_type' => 'authorization_code',
            'code' => $code,
        ]]);
        $grant = $this->decode($response);
        $storeId = $grant['user_id'] ?? null;
        // An invalid code may come back as 200 with an error in the body.
        if (!\is_string($grant['access_token'] ?? null) || !\is_scalar($storeId) || 1 !== preg_match('/^\d+$/', (string) $storeId)) {
            throw new PlatformFailure(PlatformFailureKind::AccessRefused, 'The authorization code was refused.');
        }
        $scopes = preg_split('/[\s,]+/', (string) ($grant['scope'] ?? ''), -1, \PREG_SPLIT_NO_EMPTY);

        return new AccessGrant($grant['access_token'], (string) $storeId, false === $scopes ? [] : $scopes);
    }

    public function fetchStore(PlatformAccess $access): ExternalStore
    {
        $store = $this->decode($this->call('GET', $access, 'store', ['fields' => 'id,name,original_domain,main_language,created_at']));
        $domain = self::text($store['original_domain'] ?? null);

        return new ExternalStore(
            $access->externalStoreId,
            self::localized($store['name'] ?? null, self::text($store['main_language'] ?? null)) ?? 'Loja '.$access->externalStoreId,
            null === $domain ? null : 'https://'.$domain,
            self::date($store['created_at'] ?? null),
        );
    }

    public function ensureWebhooks(PlatformAccess $access): void
    {
        $url = rtrim($this->apiUrl, '/').'/api/webhooks/nuvemshop';
        if (!str_starts_with($url, 'https://')) {
            // The platform only accepts HTTPS. Locally, the reconciliation keeps the data up to date.
            $this->logger->notice('Webhooks not registered: API_URL is not HTTPS.');

            return;
        }

        $registered = [];
        foreach ($this->decodeList($this->call('GET', $access, 'webhooks', ['url' => $url, 'per_page' => self::PAGE_SIZE])) as $webhook) {
            if ($url === ($webhook['url'] ?? null)) {
                $registered[] = $webhook['event'] ?? null;
            }
        }
        foreach (array_diff(self::WEBHOOK_EVENTS, $registered) as $event) {
            $this->decode($this->call('POST', $access, 'webhooks', [], ['event' => $event, 'url' => $url]));
        }
    }

    public function fetchPage(PlatformAccess $access, PageRequest $request): ResourcePage
    {
        $resource = $request->stage->value;
        $date = ImportMode::Initial === $request->mode ? 'created_at' : 'updated_at';
        $response = $this->call('GET', $access, $resource, [
            "{$date}_min" => $request->windowStart->format(\DATE_ATOM),
            "{$date}_max" => $request->windowEnd->format(\DATE_ATOM),
            'page' => $request->page,
            'per_page' => self::PAGE_SIZE,
            'fields' => self::FIELDS[$resource] ?? throw new \LogicException("Nothing to import at stage {$resource}."),
        ]);
        $rows = $this->decodeList($response);
        $headers = $response->getHeaders(false);
        if ((int) ($headers['x-total-count'][0] ?? 0) > ImportRun::MAXIMUM_RESULTS) {
            throw new PlatformFailure(PlatformFailureKind::TooManyResults, 'The period has more results than the platform returns.');
        }

        $items = array_map(match ($request->stage) {
            ImportStage::Customers => self::customer(...),
            ImportStage::Products => self::product(...),
            ImportStage::Orders => self::order(...),
            ImportStage::Webhooks => throw new \LogicException('Webhooks have no pages.'),
        }, $rows);

        return new ResourcePage($items, str_contains(implode(',', $headers['link'] ?? []), 'rel="next"'), self::pause($headers));
    }

    public function fetchCustomer(PlatformAccess $access, string $externalId): ?CustomerSnapshot
    {
        $customer = $this->find($access, 'customers', $externalId);

        return null === $customer ? null : self::customer($customer);
    }

    public function fetchOrder(PlatformAccess $access, string $externalId): ?OrderSnapshot
    {
        $order = $this->find($access, 'orders', $externalId);

        return null === $order ? null : self::order($order);
    }

    /** @return array<string, mixed>|null */
    private function find(PlatformAccess $access, string $resource, string $externalId): ?array
    {
        $response = $this->call('GET', $access, $resource.'/'.rawurlencode($externalId), ['fields' => self::FIELDS[$resource]]);

        return 404 === $response->getStatusCode() ? null : $this->decode($response);
    }

    /**
     * @param array<string, scalar>      $query
     * @param array<string, scalar>|null $body
     */
    private function call(string $method, PlatformAccess $access, string $path, array $query = [], ?array $body = null): ResponseInterface
    {
        $options = ['query' => $query, 'headers' => ['Authorization' => 'Bearer '.$access->token]];
        if (null !== $body) {
            $options['json'] = $body;
        }

        return $this->send($method, self::API_URL.'/'.rawurlencode($access->externalStoreId).'/'.$path, $options);
    }

    /** @param array<string, mixed> $options */
    private function send(string $method, string $url, #[\SensitiveParameter] array $options): ResponseInterface
    {
        $options['headers'] = ['User-Agent' => self::USER_AGENT, 'Accept' => 'application/json'] + ($options['headers'] ?? []);
        try {
            $response = $this->http->request($method, $url, $options + ['timeout' => 15, 'max_duration' => 30, 'max_redirects' => 0]);
            $status = $response->getStatusCode();
        } catch (TransportExceptionInterface $exception) {
            throw new PlatformFailure(PlatformFailureKind::Unavailable, 'The platform did not answer.', previous: $exception);
        }

        $kind = match (true) {
            $status < 300, 404 === $status => null,
            401 === $status, 403 === $status => PlatformFailureKind::AccessRefused,
            402 === $status => PlatformFailureKind::PaymentRequired,
            429 === $status => PlatformFailureKind::RateLimited,
            $status >= 500 => PlatformFailureKind::Unavailable,
            default => PlatformFailureKind::Rejected,
        };
        if (null !== $kind) {
            throw new PlatformFailure($kind, "The platform answered {$status}.", (int) ($response->getHeaders(false)['x-rate-limit-reset'][0] ?? 0));
        }

        return $response;
    }

    /** @return array<string, mixed> */
    private function decode(ResponseInterface $response): array
    {
        if (404 === $response->getStatusCode()) {
            throw new PlatformFailure(PlatformFailureKind::Rejected, 'The platform answered 404.');
        }

        try {
            return $response->toArray(false);
        } catch (ExceptionInterface $exception) {
            throw new PlatformFailure(PlatformFailureKind::Unavailable, 'The platform sent an unreadable answer.', previous: $exception);
        }
    }

    /**
     * An empty list, or a page after the last one, comes back as 404.
     *
     * @return list<array<string, mixed>>
     */
    private function decodeList(ResponseInterface $response): array
    {
        return 404 === $response->getStatusCode() ? [] : array_values(array_filter($this->decode($response), is_array(...)));
    }

    /** @param array<string, list<string>> $headers */
    private static function pause(array $headers): int
    {
        $remaining = $headers['x-rate-limit-remaining'][0] ?? null;

        return null !== $remaining && (int) $remaining < self::RATE_LIMIT_RESERVE ? 1000 : 0;
    }

    /** @param array<string, mixed> $customer */
    private static function customer(array $customer): CustomerSnapshot
    {
        $address = \is_array($customer['default_address'] ?? null) ? $customer['default_address'] : [];

        return new CustomerSnapshot(
            self::identifier($customer),
            self::text($customer['name'] ?? null) ?? '',
            self::text($customer['email'] ?? null),
            self::text($customer['phone'] ?? null) ?? self::text($address['phone'] ?? null),
            self::date($customer['created_at'] ?? null),
            self::date($customer['updated_at'] ?? null),
        );
    }

    /** @param array<string, mixed> $product */
    private static function product(array $product): ProductSnapshot
    {
        return new ProductSnapshot(
            self::identifier($product),
            self::localized($product['name'] ?? null, null) ?? '',
            self::date($product['created_at'] ?? null),
            self::date($product['updated_at'] ?? null),
        );
    }

    /** @param array<string, mixed> $order */
    private static function order(array $order): OrderSnapshot
    {
        $lines = [];
        foreach (\is_array($order['products'] ?? null) ? $order['products'] : [] as $line) {
            $lines[] = new OrderLine(
                (string) ($line['product_id'] ?? ''),
                self::localized($line['name'] ?? null, null) ?? '',
                (int) ($line['quantity'] ?? 0),
                self::amount($line['price'] ?? null),
            );
        }

        return new OrderSnapshot(
            self::identifier($order),
            \is_array($order['customer'] ?? null) && isset($order['customer']['id']) ? (string) $order['customer']['id'] : null,
            (string) ($order['number'] ?? ''),
            self::text($order['status'] ?? null) ?? 'open',
            self::text($order['payment_status'] ?? null) ?? 'pending',
            self::amount($order['total'] ?? null),
            self::text($order['currency'] ?? null) ?? 'BRL',
            isset($order['paid_at']) ? self::date($order['paid_at']) : null,
            isset($order['cancelled_at']) ? self::date($order['cancelled_at']) : null,
            self::date($order['created_at'] ?? null),
            self::date($order['updated_at'] ?? null),
            $lines,
        );
    }

    /** @param array<string, mixed> $row */
    private static function identifier(array $row): string
    {
        $identifier = $row['id'] ?? null;
        if (!\is_int($identifier) && !\is_string($identifier)) {
            throw new PlatformFailure(PlatformFailureKind::Unavailable, 'The platform sent a record without an id.');
        }

        return (string) $identifier;
    }

    private static function amount(mixed $value): string
    {
        return is_numeric($value) ? (string) $value : '0';
    }

    private static function text(mixed $value): ?string
    {
        // PostgreSQL does not store NUL bytes.
        $text = \is_scalar($value) ? trim(str_replace("\0", '', (string) $value)) : '';

        return '' === $text ? null : $text;
    }

    /** Names come as one text per language. Portuguese first, since the product serves Brazilian stores. */
    private static function localized(mixed $value, ?string $language): ?string
    {
        if (!\is_array($value)) {
            return self::text($value);
        }
        foreach ([$value[$language ?? 'pt'] ?? null, $value['pt'] ?? null, ...array_values($value)] as $candidate) {
            if (null !== $text = self::text($candidate)) {
                return $text;
            }
        }

        return null;
    }

    private static function date(mixed $value): \DateTimeImmutable
    {
        try {
            return new \DateTimeImmutable(self::text($value) ?? throw new \InvalidArgumentException('Missing date.'));
        } catch (\Exception $exception) {
            throw new PlatformFailure(PlatformFailureKind::Unavailable, 'The platform sent an invalid date.', previous: $exception);
        }
    }
}
