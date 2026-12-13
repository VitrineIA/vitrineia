<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * IAM: usuários, identidades externas, equipes (memberships), convites, tokens e auditoria.
 */
final class Version20261213000200_CreateIamTables extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'IAM: initial schema';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE iam_users (
                id BIGSERIAL PRIMARY KEY,
                uuid UUID NOT NULL UNIQUE,
                email VARCHAR(254) NOT NULL UNIQUE,
                name VARCHAR(120) NOT NULL,
                password_hash VARCHAR(255) DEFAULT NULL,
                email_verified_at TIMESTAMPTZ DEFAULT NULL,
                created_at TIMESTAMPTZ NOT NULL,
                updated_at TIMESTAMPTZ NOT NULL
            )
            SQL);

        $this->addSql(<<<'SQL'
            CREATE TABLE iam_external_identities (
                id BIGSERIAL PRIMARY KEY,
                user_uuid UUID NOT NULL REFERENCES iam_users (uuid) ON DELETE CASCADE,
                provider VARCHAR(32) NOT NULL,
                subject VARCHAR(255) NOT NULL,
                linked_at TIMESTAMPTZ NOT NULL,
                CONSTRAINT uq_iam_external_identity UNIQUE (provider, subject),
                CONSTRAINT uq_iam_external_identity_user UNIQUE (user_uuid, provider)
            )
            SQL);

        $this->addSql(<<<'SQL'
            CREATE TABLE iam_memberships (
                id BIGSERIAL PRIMARY KEY,
                store_uuid UUID NOT NULL,
                user_uuid UUID NOT NULL REFERENCES iam_users (uuid) ON DELETE CASCADE,
                role VARCHAR(16) NOT NULL CHECK (role IN ('owner', 'manager')),
                joined_at TIMESTAMPTZ NOT NULL,
                CONSTRAINT uq_iam_membership UNIQUE (store_uuid, user_uuid)
            )
            SQL);
        $this->addSql('CREATE INDEX idx_iam_memberships_user ON iam_memberships (user_uuid)');

        $this->addSql(<<<'SQL'
            CREATE TABLE iam_invitations (
                id BIGSERIAL PRIMARY KEY,
                uuid UUID NOT NULL UNIQUE,
                store_uuid UUID NOT NULL,
                email VARCHAR(254) NOT NULL,
                role VARCHAR(16) NOT NULL CHECK (role IN ('owner', 'manager')),
                invited_by UUID NOT NULL,
                token_hash CHAR(64) NOT NULL UNIQUE,
                status VARCHAR(16) NOT NULL,
                expires_at TIMESTAMPTZ NOT NULL,
                created_at TIMESTAMPTZ NOT NULL,
                accepted_at TIMESTAMPTZ DEFAULT NULL,
                accepted_by UUID DEFAULT NULL
            )
            SQL);
        $this->addSql('CREATE INDEX idx_iam_invitations_store ON iam_invitations (store_uuid, status)');

        $this->addSql(<<<'SQL'
            CREATE TABLE iam_one_time_tokens (
                id BIGSERIAL PRIMARY KEY,
                user_uuid UUID NOT NULL REFERENCES iam_users (uuid) ON DELETE CASCADE,
                purpose VARCHAR(32) NOT NULL,
                token_hash CHAR(64) NOT NULL UNIQUE,
                expires_at TIMESTAMPTZ NOT NULL,
                used_at TIMESTAMPTZ DEFAULT NULL,
                created_at TIMESTAMPTZ NOT NULL
            )
            SQL);
        $this->addSql('CREATE INDEX idx_iam_ott_user ON iam_one_time_tokens (user_uuid, purpose)');

        $this->addSql(<<<'SQL'
            CREATE TABLE iam_refresh_tokens (
                id BIGSERIAL PRIMARY KEY,
                uuid UUID NOT NULL UNIQUE,
                family_uuid UUID NOT NULL,
                user_uuid UUID NOT NULL REFERENCES iam_users (uuid) ON DELETE CASCADE,
                token_hash CHAR(64) NOT NULL UNIQUE,
                expires_at TIMESTAMPTZ NOT NULL,
                rotated_at TIMESTAMPTZ DEFAULT NULL,
                revoked_at TIMESTAMPTZ DEFAULT NULL,
                created_at TIMESTAMPTZ NOT NULL,
                ip VARCHAR(45) DEFAULT NULL,
                user_agent VARCHAR(255) DEFAULT NULL
            )
            SQL);
        $this->addSql('CREATE INDEX idx_iam_refresh_family ON iam_refresh_tokens (family_uuid)');
        $this->addSql('CREATE INDEX idx_iam_refresh_user ON iam_refresh_tokens (user_uuid)');

        $this->addSql(<<<'SQL'
            CREATE TABLE iam_oauth_states (
                id BIGSERIAL PRIMARY KEY,
                state_hash CHAR(64) NOT NULL UNIQUE,
                provider VARCHAR(32) NOT NULL,
                intent VARCHAR(16) NOT NULL,
                user_uuid UUID DEFAULT NULL,
                invitation_token VARCHAR(512) DEFAULT NULL,
                redirect_to VARCHAR(255) DEFAULT NULL,
                code_verifier VARCHAR(128) NOT NULL,
                nonce VARCHAR(128) NOT NULL,
                expires_at TIMESTAMPTZ NOT NULL,
                used_at TIMESTAMPTZ DEFAULT NULL,
                created_at TIMESTAMPTZ NOT NULL
            )
            SQL);

        $this->addSql(<<<'SQL'
            CREATE TABLE iam_audit_events (
                id BIGSERIAL PRIMARY KEY,
                uuid UUID NOT NULL UNIQUE,
                store_uuid UUID DEFAULT NULL,
                actor_uuid UUID DEFAULT NULL,
                action VARCHAR(64) NOT NULL,
                target_id VARCHAR(64) DEFAULT NULL,
                metadata JSONB NOT NULL DEFAULT '{}',
                ip VARCHAR(45) DEFAULT NULL,
                user_agent VARCHAR(255) DEFAULT NULL,
                occurred_at TIMESTAMPTZ NOT NULL
            )
            SQL);
        $this->addSql('CREATE INDEX idx_iam_audit_store ON iam_audit_events (store_uuid, occurred_at DESC)');
        $this->addSql('CREATE INDEX idx_iam_audit_actor ON iam_audit_events (actor_uuid, occurred_at DESC)');
    }

    public function down(Schema $schema): void
    {
        foreach (['iam_audit_events', 'iam_oauth_states', 'iam_refresh_tokens', 'iam_one_time_tokens', 'iam_invitations', 'iam_memberships', 'iam_external_identities', 'iam_users'] as $table) {
            $this->addSql("DROP TABLE {$table}");
        }
    }
}
