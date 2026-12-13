<?php

declare(strict_types=1);

namespace Tests\Functional\Runtime;

use Modules\Shared\Infrastructure\Tenancy\TenantContext;
use Tests\Functional\ApiTestCase;

/**
 * No Swoole o mesmo container atende muitas requisições. Estes testes rodam várias requisições
 * no mesmo kernel (disableReboot) e garantem que nada de uma requisição vaza para a próxima.
 */
final class LongRunningProcessTest extends ApiTestCase
{
    public function test_authenticated_user_does_not_leak_to_next_request(): void
    {
        $this->register('ana@loja.com');
        $token = $this->login('ana@loja.com');

        $this->api('GET', '/api/me', null, $token);
        $this->assertStatus(200);
        $this->assertError(401, 'unauthenticated', $this->api('GET', '/api/me'));
    }

    public function test_tenant_context_is_reset_between_requests(): void
    {
        $this->register('ana@loja.com');
        $token = $this->login('ana@loja.com');
        $store = $this->createStore($token);

        $this->api('GET', "/api/stores/{$store}", null, $token);
        $this->assertStatus(200);
        $this->api('GET', '/api/me', null, $token);

        /** @var TenantContext $tenant */
        $tenant = static::getContainer()->get(TenantContext::class);
        self::assertNull($tenant->storeId());
    }

    public function test_users_do_not_see_each_other_stores_in_same_process(): void
    {
        $this->register('a@loja.com');
        $this->register('b@loja.com');
        $a = $this->login('a@loja.com');
        $b = $this->login('b@loja.com');
        $storeA = $this->createStore($a, 'Loja A');

        $this->api('GET', "/api/stores/{$storeA}", null, $a);
        $this->assertStatus(200);
        $this->assertError(404, 'not_found', $this->api('GET', "/api/stores/{$storeA}", null, $b));
        self::assertSame([], $this->api('GET', '/api/me', null, $b)['stores']);
    }

    public function test_recovers_from_dropped_database_connection(): void
    {
        $this->api('GET', '/health');
        $this->assertStatus(200);

        // Simula o PostgreSQL derrubando a conexão ociosa do worker
        $pid = $this->db()->fetchOne('SELECT pg_backend_pid()');
        $this->db()->close();
        $params = $this->db()->getParams();
        $admin = \Doctrine\DBAL\DriverManager::getConnection(['driver' => 'pdo_pgsql'] + array_intersect_key($params, array_flip(['host', 'port', 'user', 'password', 'dbname'])));
        $admin->executeQuery('SELECT pg_terminate_backend(?)', [$pid]);
        $admin->close();

        $json = $this->api('GET', '/health');
        $this->assertStatus(200);
        self::assertSame('ok', $json['database']);
    }

    public function test_leftover_transaction_is_rolled_back(): void
    {
        $this->db()->beginTransaction();
        $this->db()->executeStatement("INSERT INTO store_stores (uuid, name, slug, created_by, created_at, updated_at) VALUES (gen_random_uuid(), 'x', 'vazou', gen_random_uuid(), now(), now())");

        $this->api('GET', '/health');

        self::assertFalse($this->db()->isTransactionActive());
        self::assertFalse($this->db()->fetchOne("SELECT 1 FROM store_stores WHERE slug = 'vazou'"));
    }
}
