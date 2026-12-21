<?php

declare(strict_types=1);

namespace Tests\Functional\Integration;

use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\DelayStamp;
use Symfony\Component\Messenger\Stamp\ReceivedStamp;
use Symfony\Component\Messenger\Stamp\TransportMessageIdStamp;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;
use Tests\Functional\ApiTestCase;
use Tests\Support\FakeNuvemshop;
use Tests\Support\InterruptionRecorder;

abstract class IntegrationTestCase extends ApiTestCase
{
    private const string WEBHOOK_SECRET = 'test-nuvemshop-client-secret';

    protected string $token;
    protected string $storeId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->clock()->set('2026-12-21 12:00:00');
        $this->register('dona@loja.com');
        $this->token = $this->login('dona@loja.com');
        $this->storeId = $this->createStore($this->token);
    }

    /** Access tokens are checked against the real time, so they are issued outside the frozen clock. */
    protected function login(string $email, string $password = self::PASSWORD): string
    {
        $frozen = $this->clock()->now();
        $this->clock()->set(new \DateTimeImmutable('now', new \DateTimeZone('UTC')));
        $token = parent::login($email, $password);
        $this->clock()->set($frozen);

        return $token;
    }

    protected function nuvemshop(): FakeNuvemshop
    {
        /** @var FakeNuvemshop $nuvemshop */
        $nuvemshop = static::getContainer()->get(FakeNuvemshop::class);

        return $nuvemshop;
    }

    protected function interruptions(): InterruptionRecorder
    {
        /** @var InterruptionRecorder $recorder */
        $recorder = static::getContainer()->get(InterruptionRecorder::class);

        return $recorder;
    }

    protected function path(string $suffix = '', ?string $storeId = null): string
    {
        return '/api/stores/'.($storeId ?? $this->storeId).'/integrations/nuvemshop'.$suffix;
    }

    protected function authorizationState(?string $token = null, ?string $storeId = null): string
    {
        $json = $this->api('POST', $this->path('/authorization', $storeId), null, $token ?? $this->token);
        $this->assertStatus(200);
        parse_str((string) parse_url((string) $json['url'], \PHP_URL_QUERY), $query);
        self::assertIsString($query['state'] ?? null);

        return $query['state'];
    }

    /** @return array<string, mixed> */
    protected function connect(?string $token = null, ?string $storeId = null): array
    {
        $state = $this->authorizationState($token, $storeId);

        return $this->api('POST', $this->path('', $storeId), ['code' => 'valid-code', 'state' => $state], $token ?? $this->token);
    }

    protected function connectAndImport(): void
    {
        $this->connect();
        $this->assertStatus(201);
        $this->drainQueue();
        self::assertSame('synchronized', $this->connectionData()['status']);
    }

    /** @return array<string, mixed> */
    protected function connectionData(): array
    {
        $json = $this->api('GET', $this->path(), null, $this->token);
        $this->assertStatus(200);

        return $json['data'];
    }

    /** @param array<string, mixed> $payload */
    protected function webhook(array $payload, string $suffix = '', ?string $signature = null): void
    {
        $body = json_encode($payload, \JSON_THROW_ON_ERROR);
        $this->client->request('POST', '/api/webhooks/nuvemshop'.$suffix, server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_LINKEDSTORE_HMAC_SHA256' => $signature ?? hash_hmac('sha256', $body, self::WEBHOOK_SECRET),
        ], content: $body);
    }

    protected function notify(string $event, ?string $resourceId = null): void
    {
        $this->webhook(['store_id' => 789, 'event' => $event, 'id' => (int) ($resourceId ?? 1234)]);
        $this->assertStatus(200);
        $this->drainQueue();
    }

    /** @return list<Envelope> everything waiting, including messages whose delay has not passed yet */
    protected function queued(): array
    {
        $identify = static fn (Envelope $envelope) => $envelope->last(TransportMessageIdStamp::class)?->getId();
        $handled = array_map($identify, $this->transport()->getAcknowledged());

        return array_values(array_filter($this->transport()->getSent(), static fn (Envelope $envelope) => !\in_array($identify($envelope), $handled, true)));
    }

    /**
     * Plays the role of the worker, one message at a time. Read the queue before the next HTTP request:
     * the kernel resets the in-memory transport between requests.
     *
     * @return list<int> delay, in milliseconds, of each message handled
     */
    protected function drainQueue(?int $limit = null): array
    {
        $delays = [];
        while (null === $limit || \count($delays) < $limit) {
            $envelope = $this->queued()[0] ?? null;
            if (null === $envelope) {
                break;
            }
            self::assertLessThan(200, \count($delays), 'the queue does not end');
            $this->transport()->ack($envelope);
            $delays[] = $envelope->last(DelayStamp::class)?->getDelay() ?? 0;
            $this->handle($envelope->getMessage());
        }

        return $delays;
    }

    protected function handle(object $message): void
    {
        /** @var \Doctrine\ORM\EntityManagerInterface $entityManager */
        $entityManager = static::getContainer()->get('doctrine.orm.default_entity_manager');
        $entityManager->clear(); // the worker resets the services between messages
        /** @var MessageBusInterface $bus */
        $bus = static::getContainer()->get('messenger.bus.default');
        $bus->dispatch(new Envelope($message, [new ReceivedStamp('integration')]));
    }

    /** Runs the hourly command and the message it queues; the stores' own messages stay in the queue. */
    protected function reconcile(): void
    {
        $command = new Application(static::$kernel ?? throw new \LogicException('Kernel not booted.'))->find('integration:reconcile');
        self::assertSame(0, new CommandTester($command)->execute([]));
        $this->drainQueue(1);
    }

    protected function rowsIn(string $table): int
    {
        return (int) $this->connection()->fetchOne("SELECT COUNT(*) FROM {$table}");
    }

    private function transport(): InMemoryTransport
    {
        /** @var InMemoryTransport $transport */
        $transport = static::getContainer()->get('messenger.transport.integration');

        return $transport;
    }
}
