<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Integration: connection to the e-commerce platform, import runs and the mirror of its data (ADR 0014).
 */
final class Version20261221180000_CreateIntegrationTables extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Integration: connections, import runs, mirrored data and privacy requests';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE integration_connections (
                id BIGSERIAL PRIMARY KEY,
                uuid UUID NOT NULL UNIQUE,
                store_uuid UUID NOT NULL UNIQUE,
                platform VARCHAR(32) NOT NULL,
                external_store_id VARCHAR(32) NOT NULL,
                external_store_name VARCHAR(255) NOT NULL,
                external_store_url VARCHAR(255) DEFAULT NULL,
                external_created_at TIMESTAMPTZ NOT NULL,
                encrypted_token TEXT DEFAULT NULL,
                status VARCHAR(20) NOT NULL,
                failure_reason VARCHAR(32) DEFAULT NULL,
                disconnect_reason VARCHAR(32) DEFAULT NULL,
                connected_by UUID NOT NULL,
                connected_at TIMESTAMPTZ NOT NULL,
                last_synchronized_at TIMESTAMPTZ DEFAULT NULL,
                disconnected_at TIMESTAMPTZ DEFAULT NULL,
                updated_at TIMESTAMPTZ NOT NULL
            )
            SQL);
        // An active external store belongs to a single VitrineIA store.
        $this->addSql("CREATE UNIQUE INDEX uniq_integration_active_external_store ON integration_connections (platform, external_store_id) WHERE status <> 'disconnected'");
        $this->addSql('CREATE INDEX idx_integration_connections_external_store ON integration_connections (platform, external_store_id)');

        $this->addSql(<<<'SQL'
            CREATE TABLE integration_import_runs (
                id BIGSERIAL PRIMARY KEY,
                uuid UUID NOT NULL UNIQUE,
                connection_uuid UUID NOT NULL REFERENCES integration_connections (uuid) ON DELETE CASCADE,
                store_uuid UUID NOT NULL,
                mode VARCHAR(20) NOT NULL,
                status VARCHAR(20) NOT NULL,
                stage VARCHAR(20) NOT NULL,
                period_start TIMESTAMPTZ NOT NULL,
                period_end TIMESTAMPTZ NOT NULL,
                window_start TIMESTAMPTZ NOT NULL,
                window_end TIMESTAMPTZ NOT NULL,
                page INT NOT NULL,
                step INT NOT NULL,
                attempts INT NOT NULL,
                started_at TIMESTAMPTZ NOT NULL,
                finished_at TIMESTAMPTZ DEFAULT NULL,
                updated_at TIMESTAMPTZ NOT NULL
            )
            SQL);
        $this->addSql('CREATE INDEX idx_integration_import_runs_connection ON integration_import_runs (connection_uuid, uuid)');
        $this->addSql("CREATE UNIQUE INDEX uniq_integration_running_import ON integration_import_runs (connection_uuid) WHERE status = 'running'");

        $this->addSql(<<<'SQL'
            CREATE TABLE integration_authorization_states (
                id BIGSERIAL PRIMARY KEY,
                state_hash CHAR(64) NOT NULL UNIQUE,
                store_uuid UUID NOT NULL,
                user_uuid UUID NOT NULL,
                expires_at TIMESTAMPTZ NOT NULL
            )
            SQL);

        $this->addSql(<<<'SQL'
            CREATE TABLE integration_customers (
                id BIGSERIAL PRIMARY KEY,
                store_uuid UUID NOT NULL,
                external_id VARCHAR(64) NOT NULL,
                name TEXT NOT NULL,
                email TEXT DEFAULT NULL,
                phone TEXT DEFAULT NULL,
                external_created_at TIMESTAMPTZ NOT NULL,
                external_updated_at TIMESTAMPTZ NOT NULL,
                UNIQUE (store_uuid, external_id)
            )
            SQL);

        $this->addSql(<<<'SQL'
            CREATE TABLE integration_products (
                id BIGSERIAL PRIMARY KEY,
                store_uuid UUID NOT NULL,
                external_id VARCHAR(64) NOT NULL,
                name TEXT NOT NULL,
                external_created_at TIMESTAMPTZ NOT NULL,
                external_updated_at TIMESTAMPTZ NOT NULL,
                UNIQUE (store_uuid, external_id)
            )
            SQL);

        $this->addSql(<<<'SQL'
            CREATE TABLE integration_orders (
                id BIGSERIAL PRIMARY KEY,
                store_uuid UUID NOT NULL,
                external_id VARCHAR(64) NOT NULL,
                customer_external_id VARCHAR(64) DEFAULT NULL,
                number VARCHAR(64) NOT NULL,
                status VARCHAR(32) NOT NULL,
                payment_status VARCHAR(32) NOT NULL,
                total NUMERIC(14, 2) NOT NULL,
                currency VARCHAR(8) NOT NULL,
                paid_at TIMESTAMPTZ DEFAULT NULL,
                cancelled_at TIMESTAMPTZ DEFAULT NULL,
                lines JSONB NOT NULL,
                external_created_at TIMESTAMPTZ NOT NULL,
                external_updated_at TIMESTAMPTZ NOT NULL,
                UNIQUE (store_uuid, external_id)
            )
            SQL);
        $this->addSql('CREATE INDEX idx_integration_orders_customer ON integration_orders (store_uuid, customer_external_id, external_created_at)');

        $this->addSql(<<<'SQL'
            CREATE TABLE integration_erased_customers (
                id BIGSERIAL PRIMARY KEY,
                store_uuid UUID NOT NULL,
                external_id VARCHAR(64) NOT NULL,
                erased_at TIMESTAMPTZ NOT NULL,
                UNIQUE (store_uuid, external_id)
            )
            SQL);

        $this->addSql(<<<'SQL'
            CREATE TABLE integration_data_requests (
                id BIGSERIAL PRIMARY KEY,
                uuid UUID NOT NULL UNIQUE,
                store_uuid UUID NOT NULL,
                external_request_id VARCHAR(64) NOT NULL,
                customer_external_id VARCHAR(64) NOT NULL,
                requested_at TIMESTAMPTZ NOT NULL,
                UNIQUE (store_uuid, external_request_id)
            )
            SQL);
    }

    public function down(Schema $schema): void
    {
        foreach (['integration_data_requests', 'integration_erased_customers', 'integration_orders', 'integration_products', 'integration_customers', 'integration_authorization_states', 'integration_import_runs', 'integration_connections'] as $table) {
            $this->addSql("DROP TABLE {$table}");
        }
    }
}
