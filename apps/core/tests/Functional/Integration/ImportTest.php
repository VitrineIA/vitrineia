<?php

declare(strict_types=1);

namespace Tests\Functional\Integration;

use Modules\Integration\Application\Port\PlatformFailureKind;

final class ImportTest extends IntegrationTestCase
{
    private function addCustomers(int $total): void
    {
        for ($number = 1; $number <= $total; ++$number) {
            $this->nuvemshop()->addCustomer((string) $number);
        }
    }

    private function connectionStatus(): string
    {
        return (string) $this->connection()->fetchOne('SELECT status FROM integration_connections');
    }

    public function test_interrupted_import_continues_from_where_it_stopped(): void
    {
        $this->addCustomers(7); // 4 pages of 2
        $this->connect();
        $this->drainQueue(3); // webhooks and the first two pages
        self::assertSame(4, $this->rowsIn('integration_customers'));

        $this->nuvemshop()->failWith(PlatformFailureKind::Unavailable);
        $delays = $this->drainQueue();
        self::assertSame([0, 10_000, 30_000, 90_000, 270_000, 810_000], $delays);
        self::assertSame('failed', $this->connectionStatus());
        self::assertSame(4, $this->rowsIn('integration_customers'));

        $this->nuvemshop()->recover();
        $this->nuvemshop()->requestedPages = [];
        $this->api('POST', $this->path('/synchronization'), null, $this->token);
        $this->assertStatus(202);
        $this->drainQueue();

        self::assertSame(['customers:3', 'customers:4', 'products:1', 'orders:1'], $this->nuvemshop()->requestedPages);
        self::assertSame('synchronized', $this->connectionStatus());
        self::assertSame(7, $this->rowsIn('integration_customers'));
        self::assertSame(1, $this->rowsIn('integration_import_runs'));
    }

    public function test_repeated_step_is_ignored(): void
    {
        $this->addCustomers(5);
        $this->connect();
        $this->drainQueue(1);
        $message = $this->queued()[0]->getMessage();
        $this->drainQueue(1);

        $this->handle($message); // redelivered by the queue

        self::assertCount(1, $this->queued(), 'a repeated step started a second chain');
        $this->drainQueue();
        self::assertSame(5, $this->rowsIn('integration_customers'));
    }

    public function test_rate_limit_waits_what_the_platform_asks_without_giving_up(): void
    {
        $this->addCustomers(1);
        $this->connect();
        $this->drainQueue(1);
        $this->nuvemshop()->failWith(PlatformFailureKind::RateLimited, 4000);

        self::assertSame([0, 4000, 4000, 4000, 4000, 4000, 4000, 4000, 4000, 4000], $this->drainQueue(10));
        self::assertSame('importing', $this->connectionStatus());

        $this->nuvemshop()->recover();
        $this->drainQueue();
        self::assertSame('synchronized', $this->connectionStatus());
    }

    public function test_splits_the_period_when_there_are_too_many_results(): void
    {
        $nuvemshop = $this->nuvemshop();
        $nuvemshop->maximumResults = 3;
        for ($number = 0; $number < 12; ++$number) {
            $nuvemshop->addCustomer((string) $number, createdAt: \sprintf('2026-%02d-15 UTC', 1 + $number));
        }

        $this->connect();
        $this->drainQueue();

        self::assertSame('synchronized', $this->connectionStatus());
        self::assertSame(12, $this->rowsIn('integration_customers'));
    }

    public function test_revoked_access_stops_everything_and_warns_other_modules(): void
    {
        $this->connect();
        $this->nuvemshop()->failWith(PlatformFailureKind::AccessRefused);
        $this->drainQueue();

        $data = $this->connectionData();
        self::assertSame('failed', $data['status']);
        self::assertSame('access_revoked', $data['failureReason']);
        self::assertSame(['access_revoked'], array_column($this->interruptions()->events, 'reason'));

        $this->reconcile();
        self::assertSame([], $this->queued(), 'only a new authorization solves it');

        $this->nuvemshop()->recover();
        $this->connectAndImport();
    }

    public function test_disconnecting_cancels_the_import(): void
    {
        $this->addCustomers(5);
        $this->connect();
        $this->drainQueue(2);
        $message = $this->queued()[0]->getMessage();
        $this->api('DELETE', $this->path(), null, $this->token);

        $this->handle($message);

        self::assertSame(2, $this->rowsIn('integration_customers'));
        self::assertSame('cancelled', $this->connection()->fetchOne('SELECT status FROM integration_import_runs'));
        self::assertSame([], $this->queued());
    }

    public function test_reconciliation_brings_what_webhooks_missed(): void
    {
        $this->addCustomers(1);
        $this->connectAndImport();
        $this->clock()->advance('+1 hour');
        $this->nuvemshop()->addCustomer('1', 'Nome Novo', '2026-12-21 12:30');
        $this->nuvemshop()->addCustomer('2', 'Cliente Novo', '2026-12-21 12:40', '2026-12-21 12:40 UTC');

        $this->reconcile();
        $this->drainQueue();

        self::assertSame(['Nome Novo', 'Cliente Novo'], $this->connection()->fetchFirstColumn('SELECT name FROM integration_customers ORDER BY external_id'));
        self::assertSame('2026-12-21T13:00:00+00:00', $this->connectionData()['lastSynchronizedAt']);
    }

    public function test_failed_reconciliation_does_not_alarm_the_merchant(): void
    {
        $this->connectAndImport();
        $this->nuvemshop()->failWith(PlatformFailureKind::Unavailable);
        $this->reconcile();
        $this->drainQueue();

        self::assertSame('synchronized', $this->connectionStatus());
        self::assertSame(['completed', 'failed'], $this->connection()->fetchFirstColumn('SELECT status FROM integration_import_runs ORDER BY id'));
    }

    public function test_reconciliation_rescues_a_lost_chain_but_leaves_a_healthy_one_alone(): void
    {
        $this->addCustomers(3);
        $this->connect();
        $this->drainQueue(1);
        $this->clock()->advance('+5 minutes');
        $this->api('POST', $this->path('/synchronization'), null, $this->token); // also empties the in-memory queue
        self::assertSame([], $this->queued());

        $this->clock()->advance('+1 hour');
        $this->reconcile();
        $this->drainQueue();
        self::assertSame('synchronized', $this->connectionStatus());
        self::assertSame(3, $this->rowsIn('integration_customers'));
    }
}
