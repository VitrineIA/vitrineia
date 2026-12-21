<?php

declare(strict_types=1);

namespace Tests\Functional\Integration;

use Modules\Integration\Application\Port\PlatformFailure;
use Modules\Integration\Application\Port\PlatformFailureKind;
use Modules\Integration\Infrastructure\Messaging\Message\NotificationMessage;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Messenger\Exception\RecoverableMessageHandlingException;

final class WebhookTest extends IntegrationTestCase
{
    /** @return array<string, mixed> */
    private function order(string $id = '7'): array
    {
        $order = $this->connection()->fetchAssociative('SELECT * FROM integration_orders WHERE external_id = :id', ['id' => $id]);
        self::assertIsArray($order);

        return $order;
    }

    public function test_rejects_wrong_signature_and_malformed_notices(): void
    {
        $this->webhook(['store_id' => 789, 'event' => 'order/created', 'id' => 7], signature: 'forged');
        $this->assertStatus(401);
        $this->webhook(['store_id' => 789], '/store-redact', 'forged');
        $this->assertStatus(401);
        $this->webhook(['store_id' => 789, 'id' => 7]);
        $this->assertStatus(400);
        $this->webhook(['event' => 'order/created', 'id' => 7]);
        $this->assertStatus(400);
        self::assertSame([], $this->queued());
    }

    public function test_answers_before_doing_the_work(): void
    {
        $this->connectAndImport();
        $this->nuvemshop()->addOrder('7');

        $this->webhook(['store_id' => 789, 'event' => 'order/created', 'id' => 7]);
        $this->assertStatus(200);
        self::assertSame(0, $this->rowsIn('integration_orders'));
        self::assertCount(1, $this->queued());
    }

    public function test_repeated_notice_does_not_duplicate(): void
    {
        $this->connectAndImport();
        $this->nuvemshop()->addOrder('7', '1');

        $this->notify('order/created', '7');
        $this->notify('order/created', '7');

        self::assertSame(1, $this->rowsIn('integration_orders'));
        self::assertSame('89.90', $this->order()['total']);
    }

    public function test_older_version_does_not_replace_a_newer_one(): void
    {
        $this->connectAndImport();
        $this->nuvemshop()->addOrder('7', '1', 'paid', '2026-12-02');
        $this->notify('order/paid', '7');

        $this->nuvemshop()->addOrder('7', '1', 'pending', '2026-12-01'); // answer from an outdated replica
        $this->notify('order/created', '7');

        self::assertSame('paid', $this->order()['payment_status']);
    }

    public function test_deleted_customer_is_erased_and_orders_become_anonymous(): void
    {
        $this->nuvemshop()->addCustomer('1');
        $this->nuvemshop()->addOrder('7', '1');
        $this->connectAndImport();

        $this->nuvemshop()->removeCustomer('1');
        $this->notify('customer/deleted', '1');

        self::assertSame(0, $this->rowsIn('integration_customers'));
        self::assertNull($this->order()['customer_external_id']);
    }

    public function test_uninstall_invalidates_the_connection_and_warns_other_modules(): void
    {
        $this->connectAndImport();
        $this->nuvemshop()->failWith(PlatformFailureKind::AccessRefused);

        $this->notify('app/uninstalled');

        $data = $this->connectionData();
        self::assertSame('disconnected', $data['status']);
        self::assertSame('uninstalled', $data['disconnectReason']);
        self::assertNull($this->connection()->fetchOne('SELECT encrypted_token FROM integration_connections'));
        self::assertSame(['uninstalled'], array_column($this->interruptions()->events, 'reason'));
    }

    public function test_late_uninstall_notice_does_not_drop_a_reconnected_store(): void
    {
        $this->connectAndImport();

        $this->notify('app/uninstalled'); // the API still answers: the app is installed

        self::assertSame('synchronized', $this->connectionData()['status']);
    }

    public function test_suspension_and_return(): void
    {
        $this->connectAndImport();
        $this->nuvemshop()->failWith(PlatformFailureKind::PaymentRequired);
        $this->notify('app/suspended');
        self::assertSame('payment_required', $this->connectionData()['failureReason']);

        $this->nuvemshop()->recover();
        $this->notify('app/resumed');
        self::assertSame('synchronized', $this->connectionData()['status']);
    }

    public function test_rate_limited_notice_waits_and_unavailable_platform_is_retried(): void
    {
        $this->connectAndImport();
        $message = new NotificationMessage('order/created', '789', '7');

        $this->nuvemshop()->failWith(PlatformFailureKind::RateLimited, 7000);
        try {
            $this->handle($message);
            self::fail('should ask for another attempt');
        } catch (HandlerFailedException $exception) {
            $previous = $exception->getPrevious();
            self::assertInstanceOf(RecoverableMessageHandlingException::class, $previous);
            self::assertSame(7000, $previous->getRetryDelay());
        }

        $this->nuvemshop()->failWith(PlatformFailureKind::Unavailable);
        try {
            $this->handle($message);
            self::fail('should ask for another attempt');
        } catch (HandlerFailedException $exception) {
            self::assertInstanceOf(PlatformFailure::class, $exception->getPrevious());
        }
    }

    public function test_notice_from_unknown_or_disconnected_store_is_ignored(): void
    {
        $this->notify('order/created', '7');
        $this->connectAndImport();
        $this->api('DELETE', $this->path(), null, $this->token);
        $this->nuvemshop()->addOrder('7');
        $this->notify('order/created', '7');

        self::assertSame(0, $this->rowsIn('integration_orders'));
    }

    public function test_customer_redact_erases_for_good_even_when_disconnected(): void
    {
        $this->nuvemshop()->addCustomer('1');
        $this->nuvemshop()->addCustomer('2');
        $this->nuvemshop()->addOrder('7', '1');
        $this->nuvemshop()->addOrder('8', '2');
        $this->connectAndImport();
        $this->api('DELETE', $this->path(), null, $this->token);

        $this->webhook(['store_id' => 789, 'customer' => ['id' => 1, 'email' => 'cliente1@example.com'], 'orders_to_redact' => [7]], '/customers-redact');
        $this->assertStatus(200);
        self::assertStringNotContainsString('cliente1@example.com', serialize($this->queued()), 'the queue must not keep personal data');
        $this->drainQueue();
        self::assertSame(['2'], $this->connection()->fetchFirstColumn('SELECT external_id FROM integration_customers'));
        self::assertNull($this->order('7')['customer_external_id']);
        self::assertSame('2', $this->order('8')['customer_external_id']);

        // The platform still returns the person: a new import must not bring them back.
        $this->clock()->advance('+1 day');
        $this->nuvemshop()->addCustomer('1', 'Voltou', '2026-12-22');
        $this->nuvemshop()->addOrder('7', '1', 'refunded', '2026-12-22');
        $this->nuvemshop()->addOrder('9', '1', 'paid', '2026-12-22');
        $this->connectAndImport();
        self::assertSame(['2'], $this->connection()->fetchFirstColumn('SELECT external_id FROM integration_customers'));
        self::assertSame('refunded', $this->order('7')['payment_status']);
        self::assertNull($this->order('7')['customer_external_id']);
        self::assertNull($this->order('9')['customer_external_id']);
    }

    public function test_store_redact_erases_everything(): void
    {
        $this->nuvemshop()->addCustomer('1');
        $this->nuvemshop()->addProduct('1');
        $this->nuvemshop()->addOrder('7', '1');
        $this->connectAndImport();

        $this->webhook(['store_id' => 789], '/store-redact');
        $this->assertStatus(200);
        $this->drainQueue();

        foreach (['integration_connections', 'integration_import_runs', 'integration_customers', 'integration_products', 'integration_orders', 'integration_erased_customers'] as $table) {
            self::assertSame(0, $this->rowsIn($table), $table);
        }
        $this->reconcile();
        self::assertSame([], $this->queued());
        self::assertSame('not_connected', $this->connectionData()['status']);
    }

    public function test_data_request_reaches_the_merchant(): void
    {
        $this->nuvemshop()->addCustomer('1', 'Maria');
        $this->nuvemshop()->addOrder('7', '1');
        $this->connectAndImport();
        $payload = ['store_id' => 789, 'customer' => ['id' => 1], 'data_request' => ['id' => 456]];
        foreach ([1, 2] as $_) {
            $this->webhook($payload, '/customers-data-request');
            $this->assertStatus(200);
            $this->drainQueue();
        }

        $requests = $this->api('GET', $this->path('/data-requests'), null, $this->token)['data'];
        self::assertCount(1, $requests);
        self::assertSame('1', $requests[0]['customerId']);

        $data = $this->api('GET', $this->path('/data-requests/'.$requests[0]['id']), null, $this->token)['data'];
        self::assertSame('Maria', $data['customer']['name']);
        self::assertSame('Camiseta', $data['orders'][0]['lines'][0]['name']);

        $otherStore = $this->createStore($this->token, 'Outra Loja');
        $this->assertError(404, 'not_found', $this->api('GET', $this->path('/data-requests/'.$requests[0]['id'], $otherStore), null, $this->token));
    }
}
