<?php

declare(strict_types=1);

namespace Modules\Integration\Domain\Exception;

use Modules\Shared\Domain\DomainException;
use Modules\Shared\Domain\ErrorKind;

final class IntegrationException extends DomainException
{
    private function __construct(private readonly string $code_, string $message, private readonly ErrorKind $kind)
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return $this->code_;
    }

    public function kind(): ErrorKind
    {
        return $this->kind;
    }

    public static function notConfigured(): self
    {
        return new self('integration_not_configured', 'A conexão com a Nuvemshop ainda não está disponível.', ErrorKind::Conflict);
    }

    public static function invalidState(): self
    {
        return new self('invalid_state', 'O pedido de conexão expirou ou já foi usado. Comece de novo.', ErrorKind::Invalid);
    }

    public static function authorizationFailed(): self
    {
        return new self('authorization_failed', 'A Nuvemshop não confirmou a autorização. Tente conectar de novo.', ErrorKind::Conflict);
    }

    public static function missingScopes(): self
    {
        return new self('missing_scopes', 'Faltam permissões de leitura de clientes, pedidos e produtos.', ErrorKind::Conflict);
    }

    public static function externalStoreInUse(): self
    {
        return new self('external_store_in_use', 'Esta loja da Nuvemshop já está conectada a outra loja da VitrineIA.', ErrorKind::Conflict);
    }

    public static function differentExternalStore(): self
    {
        return new self('different_external_store', 'Esta loja já tem dados de outra loja da Nuvemshop. Reconecte a mesma loja.', ErrorKind::Conflict);
    }

    public static function notConnected(): self
    {
        return new self('not_connected', 'A loja não está conectada à Nuvemshop.', ErrorKind::Conflict);
    }

    public static function dataRequestNotFound(): self
    {
        return new self('not_found', 'Pedido de dados não encontrado.', ErrorKind::NotFound);
    }
}
