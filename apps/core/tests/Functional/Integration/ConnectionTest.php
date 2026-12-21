<?php

declare(strict_types=1);

namespace Tests\Functional\Integration;

final class ConnectionTest extends IntegrationTestCase
{
    public function test_store_starts_not_connected(): void
    {
        $data = $this->connectionData();

        self::assertSame('not_connected', $data['status']);
        self::assertNull($data['externalStore']);
    }

    public function test_connects_and_imports(): void
    {
        $nuvemshop = $this->nuvemshop();
        foreach (['1', '2', '3'] as $id) {
            $nuvemshop->addCustomer($id);
            $nuvemshop->addOrder($id, $id);
        }
        $nuvemshop->addProduct('1');

        $json = $this->connect();
        $this->assertStatus(201);
        self::assertSame('connected', $json['data']['status']);
        self::assertSame('Loja de Teste', $json['data']['externalStore']['name']);
    }

    public function test_import_goes_through_visible_states(): void
    {
        $this->nuvemshop()->addCustomer('1');
        $this->connect();
        $this->drainQueue(1);
        $status = $this->connection()->fetchOne('SELECT status FROM integration_connections');
        $this->drainQueue();

        $data = $this->connectionData();
        self::assertSame('importing', $status);
        self::assertSame('synchronized', $data['status']);
        self::assertSame(['customers' => 1, 'products' => 0, 'orders' => 0], $data['counts']);
        self::assertSame('2026-12-21T12:00:00+00:00', $data['lastSynchronizedAt']);
        self::assertNull($data['progress']);
        self::assertSame(1, $this->nuvemshop()->webhookRegistrations);
    }

    public function test_token_is_encrypted_and_never_returned(): void
    {
        $this->connect();
        $this->assertStatus(201);
        self::assertStringNotContainsString('nuvemshop-secret-token', (string) $this->response()->getContent());

        $stored = (string) $this->connection()->fetchOne('SELECT encrypted_token FROM integration_connections');
        self::assertStringStartsWith('v1:', $stored);
        self::assertStringNotContainsString('nuvemshop-secret-token', (string) base64_decode(substr($stored, 3), true));
    }

    public function test_state_works_once_and_expires(): void
    {
        $state = $this->authorizationState();
        $this->api('POST', $this->path(), ['code' => 'valid-code', 'state' => $state], $this->token);
        $this->assertStatus(201);
        $this->assertError(400, 'invalid_state', $this->api('POST', $this->path(), ['code' => 'valid-code', 'state' => $state], $this->token));

        $expired = $this->authorizationState();
        $this->clock()->advance('+11 minutes');
        $this->assertError(400, 'invalid_state', $this->api('POST', $this->path(), ['code' => 'valid-code', 'state' => $expired], $this->token));
    }

    /** Someone else finishing the flow would hand their customers to whoever sent the link. */
    public function test_state_belongs_to_the_user_and_store_that_started_it(): void
    {
        $manager = $this->addMember($this->storeId, $this->token, 'gerente@loja.com', 'manager');
        $state = $this->authorizationState();
        $this->assertError(400, 'invalid_state', $this->api('POST', $this->path(), ['code' => 'valid-code', 'state' => $state], $manager));

        $otherStore = $this->createStore($this->token, 'Outra Loja');
        $this->assertError(400, 'invalid_state', $this->api('POST', $this->path('', $otherStore), ['code' => 'valid-code', 'state' => $state], $this->token));

        $this->api('POST', $this->path(), ['code' => 'valid-code', 'state' => $state], $this->token);
        $this->assertStatus(201);
    }

    public function test_refused_code_and_missing_scopes(): void
    {
        $body = ['code' => 'refused', 'state' => $this->authorizationState()];
        $this->assertError(409, 'authorization_failed', $this->api('POST', $this->path(), $body, $this->token));

        $this->nuvemshop()->scopes = ['read_customers', 'read_products'];
        $this->assertError(409, 'missing_scopes', $this->connect());
        self::assertSame(0, $this->rowsIn('integration_connections'));
    }

    public function test_validation(): void
    {
        $this->assertError(422, 'validation_failed', $this->api('POST', $this->path(), ['code' => ''], $this->token));
    }

    public function test_external_store_belongs_to_a_single_store(): void
    {
        $this->connect();
        $this->assertStatus(201);
        $otherStore = $this->createStore($this->token, 'Outra Loja');

        $this->assertError(409, 'external_store_in_use', $this->connect(storeId: $otherStore));
    }

    public function test_cannot_switch_to_another_external_store(): void
    {
        $this->connect();
        $this->api('DELETE', $this->path(), null, $this->token);
        $this->nuvemshop()->externalStoreId = '555';

        $this->assertError(409, 'different_external_store', $this->connect());
    }

    public function test_disconnect_discards_the_token_warns_other_modules_and_keeps_data(): void
    {
        $this->nuvemshop()->addCustomer('1');
        $this->connectAndImport();

        $this->api('DELETE', $this->path(), null, $this->token);
        $this->assertStatus(204);

        $data = $this->connectionData();
        self::assertSame('disconnected', $data['status']);
        self::assertSame('merchant', $data['disconnectReason']);
        self::assertSame(1, $data['counts']['customers']);
        self::assertNull($this->connection()->fetchOne('SELECT encrypted_token FROM integration_connections'));
        self::assertSame(['merchant'], array_column($this->interruptions()->events, 'reason'));
        self::assertSame($this->storeId, $this->interruptions()->events[0]->storeId);

        $this->assertError(409, 'not_connected', $this->api('POST', $this->path('/synchronization'), null, $this->token));
    }

    public function test_reconnecting_only_asks_for_what_changed(): void
    {
        $this->nuvemshop()->addCustomer('1');
        $this->connectAndImport();
        $this->api('DELETE', $this->path(), null, $this->token);
        $this->clock()->advance('+3 days');
        $this->nuvemshop()->addCustomer('1', 'Nome Novo', '2026-12-23');

        $this->connectAndImport();
        self::assertSame('Nome Novo', $this->connection()->fetchOne('SELECT name FROM integration_customers'));
        self::assertSame(['initial', 'reconciliation'], $this->connection()->fetchFirstColumn('SELECT mode FROM integration_import_runs ORDER BY id'));
    }

    public function test_permissions_and_tenant_isolation(): void
    {
        $this->assertError(401, 'unauthenticated', $this->api('GET', $this->path()));

        $manager = $this->addMember($this->storeId, $this->token, 'gerente@loja.com', 'manager');
        $this->connect($manager);
        $this->assertStatus(201);

        $this->register('intruso@loja.com');
        $intruder = $this->login('intruso@loja.com');
        foreach ([['GET', ''], ['POST', ''], ['DELETE', ''], ['POST', '/authorization'], ['POST', '/synchronization'], ['GET', '/data-requests']] as [$method, $suffix]) {
            $this->assertError(404, 'not_found', $this->api($method, $this->path($suffix), null, $intruder));
        }
    }
}
