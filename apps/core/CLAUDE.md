# apps/core: regras locais do backend

API Symfony 7.4 LTS rodando no Swoole (Symfony Runtime), PHP 8.4, PostgreSQL 17, Doctrine DBAL (sem ORM).
Leia também o `CLAUDE.md` da raiz e `docs/architecture/backend-modules.md`.

## Estrutura

```
modules/
  Shared/   Shared Kernel: Identity, AggregateRoot, DomainEvent, buses, TransactionManager, JsonResponder, ConnectionGuard
  IAM/      usuários, sessões (JWT + refresh rotativo), Google OIDC, equipes, convites, permissões, auditoria
  Store/    a loja (tenant). Cria a loja; o IAM reage ao evento de integração e cria a equipe com o Owner
src/        Kernel e comandos que orquestram vários módulos (ex.: app:seed)
tests/      Unit (domínio, sem banco) e Functional (HTTP de ponta a ponta, banco de teste)
```

Cada módulo: `Domain` (puro PHP) → `Application` (Command/Query + Handler, Port, View) → `Infrastructure`
(DBAL, serviços, listeners, Integration API) → `Presentation/Http` (uma action invocável por endpoint).

## Receita de um caso de uso

1. `Application/Command/Faz.php` (DTO readonly) + `FazHandler.php` (`implements CommandHandler`, método `handle`).
2. Handler: `$this->transaction->run(fn () => ...)`, salva o agregado e chama `$this->dispatchEvents($agregado)`.
3. Action em `Presentation/Http/...Action.php` com `#[Route]`, valida com `InputValidator` e chama o `CommandBus`.
4. Rota de loja: `/api/stores/{storeId}/...` + `#[RequiresPermission('perm')]`. O `StoreAccessListener` devolve 404
   para quem não é membro e 403 sem a permissão. A regra fina (ex.: Manager só remove Manager) fica no agregado.
5. Erros de negócio: `IamException`/`StoreException` com `errorCode()` e `ErrorKind`; viram `{"error":{code,message}}`.
6. Teste unitário do invariante + teste funcional do endpoint + `docs/api/openapi.yaml` atualizado.

## Swoole

- O container vive entre requisições. Serviço com estado de requisição implementa `ResetInterface`.
- `ConnectionGuard` desfaz transação esquecida e reconecta se o PostgreSQL derrubou a conexão.
- `tests/Functional/Runtime/LongRunningProcessTest` roda várias requisições no mesmo kernel: mantenha verde.
- Em dev cada worker atende 1 requisição (`max_request=1`), então mudanças valem sem reiniciar.

## Comandos

`make test [filtro]`, `make stan`, `make deptrac`, `make cs-fix`, `make console <cmd>`, `make db-reset`.
Credenciais de dev (após `make go-hard`): `owner@vitrineia.test` / `vitrineia123` e `manager@vitrineia.test` / `vitrineia123`.
