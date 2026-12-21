<?php

declare(strict_types=1);

namespace Tests\Unit\Integration\Infrastructure;

use Modules\Integration\Application\Port\CustomerSnapshot;
use Modules\Integration\Application\Port\OrderSnapshot;
use Modules\Integration\Application\Port\PageRequest;
use Modules\Integration\Application\Port\PlatformAccess;
use Modules\Integration\Application\Port\PlatformFailure;
use Modules\Integration\Application\Port\PlatformFailureKind;
use Modules\Integration\Domain\Exception\IntegrationException;
use Modules\Integration\Domain\ValueObject\ImportMode;
use Modules\Integration\Domain\ValueObject\ImportStage;
use Modules\Integration\Infrastructure\Services\NuvemshopClient;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/** Checks our reading of the documented contract (API 2025-03). */
final class NuvemshopClientTest extends TestCase
{
    /** @var list<array{method: string, url: string, headers: string, body: string}> */
    private array $requests = [];

    private function client(MockResponse ...$responses): NuvemshopClient
    {
        return $this->clientAt('https://api.example.com', ...$responses);
    }

    private function clientAt(string $apiUrl, MockResponse ...$responses): NuvemshopClient
    {
        $http = new MockHttpClient(function (string $method, string $url, array $options) use (&$responses): MockResponse {
            $this->requests[] = ['method' => $method, 'url' => $url, 'headers' => implode("\n", $options['headers']), 'body' => (string) ($options['body'] ?? '')];

            return array_shift($responses) ?? throw new \LogicException("Unexpected request: {$method} {$url}");
        });

        return new NuvemshopClient($http, '1234', 'secret', $apiUrl, new NullLogger());
    }

    /**
     * @param array<array-key, mixed> $body
     * @param array<string, string>   $headers
     */
    private static function json(array $body, int $status = 200, array $headers = []): MockResponse
    {
        return new MockResponse(json_encode($body, \JSON_THROW_ON_ERROR), ['http_code' => $status, 'response_headers' => $headers]);
    }

    private static function access(): PlatformAccess
    {
        return new PlatformAccess('789', 'token');
    }

    private static function page(ImportStage $stage, ImportMode $mode = ImportMode::Initial): PageRequest
    {
        return new PageRequest($stage, $mode, new \DateTimeImmutable('2026-01-01 UTC'), new \DateTimeImmutable('2026-12-01 UTC'), 3);
    }

    public function test_exchanges_the_code(): void
    {
        $grant = $this->client(self::json(['access_token' => 'abc', 'token_type' => 'bearer', 'scope' => 'read_orders,write_products', 'user_id' => '789']))->exchangeCode('code');

        self::assertSame(['abc', '789', ['read_orders', 'write_products']], [$grant->token, $grant->externalStoreId, $grant->scopes]);
        self::assertStringEndsWith('/apps/authorize/token', $this->requests[0]['url']);
        self::assertStringNotContainsString('secret', $this->requests[0]['url']);
        self::assertStringContainsString('"client_secret":"secret"', $this->requests[0]['body']);
    }

    public function test_error_inside_a_successful_answer_is_a_refusal(): void
    {
        $this->expectException(PlatformFailure::class);
        $this->client(self::json(['error' => 'invalid_grant']))->exchangeCode('code');
    }

    public function test_requests_a_page_and_reads_customers(): void
    {
        $page = $this->client(self::json([[
            'id' => 101,
            'name' => 'Maria',
            'email' => 'maria@example.com',
            'phone' => null,
            'default_address' => ['phone' => '11 99999-0000'],
            'created_at' => '2026-01-03T09:11:51-03:00',
            'updated_at' => '2026-03-11T09:14:11+0000',
        ]], headers: ['Link' => '<https://api.nuvemshop.com.br/x?page=4>; rel="next"', 'X-Total-Count' => '900', 'X-Rate-Limit-Remaining' => '3']))
            ->fetchPage(self::access(), self::page(ImportStage::Customers));

        parse_str((string) parse_url($this->requests[0]['url'], \PHP_URL_QUERY), $query);
        self::assertStringStartsWith('https://api.nuvemshop.com.br/2025-03/789/customers?', $this->requests[0]['url']);
        self::assertSame(['3', '200', '2026-01-01T00:00:00+00:00'], [$query['page'], $query['per_page'], $query['created_at_min']]);
        self::assertIsString($query['fields']);
        self::assertStringNotContainsString('identification', $query['fields']);
        self::assertStringContainsString('Bearer token', $this->requests[0]['headers']);
        self::assertStringContainsString('User-Agent: VitrineIA', $this->requests[0]['headers']);

        self::assertTrue($page->hasNextPage);
        self::assertSame(1000, $page->pauseMilliseconds);
        self::assertInstanceOf(CustomerSnapshot::class, $page->items[0]);
        self::assertSame(['101', '11 99999-0000'], [$page->items[0]->externalId, $page->items[0]->phone]);
        self::assertSame('2026-01-03T12:11:51+00:00', $page->items[0]->createdAt->setTimezone(new \DateTimeZone('UTC'))->format(\DATE_ATOM));
    }

    public function test_reads_an_order(): void
    {
        $order = $this->client(self::json([
            'id' => 871254203, 'number' => 306, 'customer' => ['id' => 101], 'status' => 'open', 'payment_status' => 'paid',
            'total' => '89.00', 'currency' => 'BRL', 'paid_at' => '2026-03-11T09:14:11+0000', 'cancelled_at' => null,
            'created_at' => '2026-03-11T09:14:11+0000', 'updated_at' => '2026-03-11T09:14:11+0000',
            'products' => [['product_id' => 5, 'name' => 'Camiseta', 'quantity' => '2', 'price' => '44.50']],
        ]))->fetchOrder(self::access(), '871254203');

        self::assertInstanceOf(OrderSnapshot::class, $order);
        self::assertSame(['101', '89.00', null, 2], [$order->customerId, $order->total, $order->cancelledAt, $order->lines[0]->quantity]);
    }

    public function test_reconciliation_filters_by_update_date_and_product_name_comes_in_portuguese(): void
    {
        $page = $this->client(self::json([['id' => 1, 'name' => ['es' => 'Remera', 'pt' => 'Camiseta'], 'created_at' => '2026-01-01', 'updated_at' => '2026-01-01']]))
            ->fetchPage(self::access(), self::page(ImportStage::Products, ImportMode::Reconciliation));

        self::assertStringContainsString('updated_at_min=', $this->requests[0]['url']);
        self::assertFalse($page->hasNextPage);
        self::assertSame('Camiseta', $page->items[0]->name ?? null);
    }

    public function test_list_without_results_comes_as_not_found(): void
    {
        $page = $this->client(self::json(['code' => 404, 'message' => 'Not Found'], 404))->fetchPage(self::access(), self::page(ImportStage::Orders));

        self::assertSame([], $page->items);
        self::assertFalse($page->hasNextPage);
        self::assertNull($this->client(self::json([], 404))->fetchCustomer(self::access(), '1'));
    }

    public function test_period_with_too_many_results(): void
    {
        try {
            $this->client(self::json([], headers: ['X-Total-Count' => '10001']))->fetchPage(self::access(), self::page(ImportStage::Orders));
            self::fail('should refuse the period');
        } catch (PlatformFailure $failure) {
            self::assertSame(PlatformFailureKind::TooManyResults, $failure->kind);
        }
    }

    /** @return iterable<string, array{int, PlatformFailureKind}> */
    public static function failures(): iterable
    {
        yield 'token refused' => [401, PlatformFailureKind::AccessRefused];
        yield 'plan overdue' => [402, PlatformFailureKind::PaymentRequired];
        yield 'rate limit' => [429, PlatformFailureKind::RateLimited];
        yield 'invalid filter' => [422, PlatformFailureKind::Rejected];
        yield 'platform down' => [503, PlatformFailureKind::Unavailable];
    }

    #[DataProvider('failures')]
    public function test_translates_failures(int $status, PlatformFailureKind $kind): void
    {
        try {
            $this->client(self::json([], $status, ['X-Rate-Limit-Reset' => '1500']))->fetchStore(self::access());
            self::fail('should fail');
        } catch (PlatformFailure $failure) {
            self::assertSame($kind, $failure->kind);
            self::assertSame(1500, $failure->retryAfterMilliseconds);
            self::assertStringNotContainsString('token', $failure->getMessage());
        }
    }

    public function test_connection_problem_is_unavailability(): void
    {
        try {
            $this->client(new MockResponse('', ['error' => 'timeout']))->fetchStore(self::access());
            self::fail('should fail');
        } catch (PlatformFailure $failure) {
            self::assertSame(PlatformFailureKind::Unavailable, $failure->kind);
        }
    }

    public function test_creates_only_the_missing_webhooks(): void
    {
        $url = 'https://api.example.com/api/webhooks/nuvemshop';
        $events = ['app/uninstalled', 'app/suspended', 'app/resumed', 'customer/created', 'customer/updated', 'customer/deleted', 'order/created', 'order/updated'];
        $this->client(
            self::json(array_map(static fn (string $event) => ['id' => 1, 'event' => $event, 'url' => $url], $events)),
            self::json([], 201),
            self::json([], 201),
        )->ensureWebhooks(self::access());

        self::assertSame(['GET', 'POST', 'POST'], array_column($this->requests, 'method'));
        self::assertSame(['order/paid', 'order/cancelled'], array_map(
            static fn (array $request) => json_decode($request['body'], true)['event'],
            \array_slice($this->requests, 1),
        ));
    }

    public function test_local_environment_does_not_register_webhooks(): void
    {
        $this->clientAt('http://localhost:8000')->ensureWebhooks(self::access());

        self::assertSame([], $this->requests);
    }

    public function test_requires_configuration(): void
    {
        $this->expectException(IntegrationException::class);
        new NuvemshopClient(new MockHttpClient(), '', '', 'https://api.example.com', new NullLogger())->authorizationUrl('state');
    }
}
