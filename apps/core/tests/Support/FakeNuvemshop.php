<?php

declare(strict_types=1);

namespace Tests\Support;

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
use Modules\Integration\Domain\ValueObject\ExternalStore;
use Modules\Integration\Domain\ValueObject\ImportMode;
use Modules\Integration\Domain\ValueObject\ImportStage;

/**
 * In-memory Nuvemshop: the test decides the data and the failures. Filters by period and paginates like the real one.
 */
final class FakeNuvemshop implements EcommercePlatform
{
    public const string TOKEN = 'nuvemshop-secret-token';

    public string $externalStoreId = '789';
    /** @var list<string> */
    public array $scopes = ['read_customers', 'read_orders', 'write_products'];
    public int $pageSize = 2;
    public int $maximumResults = 10_000;
    public ?PlatformFailure $failure = null;
    /** @var list<string> pages requested, as "stage:page" */
    public array $requestedPages = [];
    public int $webhookRegistrations = 0;
    /** @var array<string, array<string, CustomerSnapshot|ProductSnapshot|OrderSnapshot>> */
    private array $records = ['customers' => [], 'products' => [], 'orders' => []];

    public function addCustomer(string $id, string $name = 'Cliente', string $updatedAt = '2026-06-01', ?string $createdAt = null): void
    {
        $this->records['customers'][$id] = new CustomerSnapshot(
            $id,
            $name,
            "cliente{$id}@example.com",
            '+5511999990000',
            new \DateTimeImmutable($createdAt ?? '2026-05-01 UTC'),
            new \DateTimeImmutable($updatedAt.' UTC'),
        );
    }

    public function removeCustomer(string $id): void
    {
        unset($this->records['customers'][$id]);
    }

    public function addProduct(string $id, string $name = 'Produto'): void
    {
        $date = new \DateTimeImmutable('2026-05-01 UTC');
        $this->records['products'][$id] = new ProductSnapshot($id, $name, $date, $date);
    }

    public function addOrder(string $id, ?string $customerId = null, string $paymentStatus = 'paid', string $updatedAt = '2026-06-01'): void
    {
        $date = new \DateTimeImmutable('2026-05-10 UTC');
        $this->records['orders'][$id] = new OrderSnapshot(
            $id,
            $customerId,
            '1'.$id,
            'open',
            $paymentStatus,
            '89.90',
            'BRL',
            'paid' === $paymentStatus ? $date : null,
            null,
            $date,
            new \DateTimeImmutable($updatedAt.' UTC'),
            [new OrderLine('1', 'Camiseta', 2, '44.95')],
        );
    }

    public function failWith(PlatformFailureKind $kind, int $retryAfterMilliseconds = 0): void
    {
        $this->failure = new PlatformFailure($kind, 'Failure chosen by the test.', $retryAfterMilliseconds);
    }

    public function recover(): void
    {
        $this->failure = null;
    }

    public function authorizationUrl(string $state): string
    {
        return 'https://www.nuvemshop.com.br/apps/1234/authorize?'.http_build_query(['state' => $state]);
    }

    public function exchangeCode(string $code): AccessGrant
    {
        if ('valid-code' !== $code) {
            throw new PlatformFailure(PlatformFailureKind::AccessRefused, 'Invalid code.');
        }

        return new AccessGrant(self::TOKEN, $this->externalStoreId, $this->scopes);
    }

    public function fetchStore(PlatformAccess $access): ExternalStore
    {
        $this->authenticate($access);

        return new ExternalStore($access->externalStoreId, 'Loja de Teste', 'https://loja.example.com', new \DateTimeImmutable('2026-01-01 UTC'));
    }

    public function ensureWebhooks(PlatformAccess $access): void
    {
        $this->authenticate($access);
        ++$this->webhookRegistrations;
    }

    public function fetchPage(PlatformAccess $access, PageRequest $request): ResourcePage
    {
        $this->authenticate($access);
        $this->requestedPages[] = "{$request->stage->value}:{$request->page}";
        $matches = array_values(array_filter(
            $this->records[$request->stage->value] ?? throw new \LogicException(ImportStage::class),
            static function (CustomerSnapshot|ProductSnapshot|OrderSnapshot $record) use ($request): bool {
                $date = ImportMode::Initial === $request->mode ? $record->createdAt : $record->updatedAt;

                return $date >= $request->windowStart && $date <= $request->windowEnd;
            },
        ));
        if (\count($matches) > $this->maximumResults) {
            throw new PlatformFailure(PlatformFailureKind::TooManyResults, 'Too many results.');
        }
        $offset = ($request->page - 1) * $this->pageSize;

        return new ResourcePage(\array_slice($matches, $offset, $this->pageSize), \count($matches) > $offset + $this->pageSize);
    }

    public function fetchCustomer(PlatformAccess $access, string $externalId): ?CustomerSnapshot
    {
        $this->authenticate($access);
        $customer = $this->records['customers'][$externalId] ?? null;

        return $customer instanceof CustomerSnapshot ? $customer : null;
    }

    public function fetchOrder(PlatformAccess $access, string $externalId): ?OrderSnapshot
    {
        $this->authenticate($access);
        $order = $this->records['orders'][$externalId] ?? null;

        return $order instanceof OrderSnapshot ? $order : null;
    }

    private function authenticate(PlatformAccess $access): void
    {
        if (null !== $this->failure) {
            throw $this->failure;
        }
        if (self::TOKEN !== $access->token) {
            throw new PlatformFailure(PlatformFailureKind::AccessRefused, 'Wrong token.');
        }
    }
}
