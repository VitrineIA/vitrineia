# apps/core: local backend rules

Symfony 7.4 LTS API running on Swoole (Symfony Runtime), PHP 8.4, PostgreSQL 17, Doctrine ORM for writes and DBAL for reads (ADR 0007).
Also read the root `CLAUDE.md` and `docs/architecture/backend-modules.md`.

## Structure

```
modules/
  Shared/   Shared Kernel: Identity, AggregateRoot, DomainEvent, buses, TransactionManager, JsonResponder, ConnectionGuard
  IAM/      users, sessions (JWT + rotating refresh), Google OIDC, teams, invitations, permissions, audit
  Store/    the store (tenant). Creates the store; IAM reacts to the integration event and creates the team with the Owner
  Integration/ connection to Nuvemshop: OAuth, encrypted token, import, webhooks and the mirror of customers, orders and products (ADR 0014)
src/        Kernel and commands that orchestrate several modules (e.g. app:seed)
tests/      Unit (domain, no database) and Functional (end-to-end HTTP, test database)
```

Each module: `Domain` (pure PHP) → `Application` (Command/Query + Handler, Port, View) → `Infrastructure`
(ORM repositories, DBAL reads, services, listeners, Integration API) → `Presentation/Http` (one invokable action per endpoint).

## Recipe for a use case

1. `Application/Command/DoSomething.php` (readonly DTO) + `DoSomethingHandler.php` (`implements CommandHandler`, `handle` method).
2. Handler: `$this->transaction->run(fn () => ...)`, saves the aggregate and calls `$this->dispatchEvents($aggregate)`.
3. Action in `Presentation/Http/...Action.php` with `#[Route]`, validates with `InputValidator` and calls the `CommandBus`.
4. Store route: `/api/stores/{storeId}/...` + `#[RequiresPermission('perm')]`. The `StoreAccessListener` returns 404
   to non-members and 403 without the permission. Fine-grained rules (e.g. a Manager can only remove Managers) live in the aggregate.
5. Business errors: `IamException`/`StoreException` with `errorCode()` and `ErrorKind`; they become `{"error":{code,message}}`.
6. Unit test for the invariant + functional test for the endpoint + updated `docs/api/openapi.yaml`.

## Swoole

- The container lives across requests. A service with request state implements `ResetInterface`.
- `ConnectionGuard` rolls back forgotten transactions and reconnects if PostgreSQL dropped the connection.
- `tests/Functional/Runtime/LongRunningProcessTest` runs several requests on the same kernel: keep it green.
- In dev each worker serves 1 request (`max_request=1`), so changes take effect without a restart.

## Doctrine ORM on Swoole (rules)

The Swoole worker serves many requests with the same `EntityManager`. The DoctrineBundle registry (`kernel.reset` tag)
calls `clear()` between requests and recreates the `EntityManager` if it was left closed. That only protects those who follow these rules:

1. **Domain without Doctrine.** XML mapping in `modules/<BC>/Infrastructure/Persistence/Doctrine/mapping/<Class>.orm.xml`
   (the subnamespace becomes a prefix: `ValueObject.ExternalIdentity.orm.xml`). New value object = DBAL type in `…/Doctrine/Type`
   registered in `config/packages/doctrine.yaml`. No `#[ORM\…]` attributes or `Collection` in `Domain` (Deptrac blocks them).
2. **ORM for writes only.** Aggregate repositories use the ORM. Listings, reports and dashboards use DBAL in the query handler.
3. **`save()` = `persist` + `flush`, always inside `TransactionManager::run()`.** `flush` writes *all* dirty
   entities, not just the repository's own: do not change an aggregate you are not going to save in the same use case.
4. **Never keep an entity in a service property** (cache, "current user", memo). After `clear()` it becomes
   detached and stale. Keep the ID and fetch it again. The same goes for `static`.
5. **An error in `flush` closes the `EntityManager`.** Do not catch the exception to keep using repositories in the same request:
   let it bubble up (it becomes an error response). The next request gets a new `EntityManager`. Always inject
   `EntityManagerInterface` (a service the registry resets), and never keep the result of `getRepository()` in a static cache.
6. **Rollback clears memory.** `DoctrineTransactionManager` calls `clear()` on rollback; do not reuse objects loaded
   before the failure.
7. **Write SQL on an ORM table: avoid it.** If unavoidable (seed, test, data fix), call `$entityManager->clear()` right
   after in the same process, otherwise the identity map returns the old version (example in `src/Command/SeedCommand.php`).
8. **Dates:** `utc_datetime` type (UTC, with microseconds). Never `datetimetz_immutable`, which loses the microseconds.
9. **Parameters:** in `IN`, pass the strings (`$id->value`); for a single parameter, pass the value object with the explicit type
   (`setParameter('store', $storeId, StoreIdType::NAME)`).
10. **Children of an aggregate** (no ORM association): the repository synchronizes them. Parent before children (FK) and removals before
    insertions, in separate `flush` calls. Models: `DoctrineUserRepository` and `DoctrineTeamRepository`.
11. **Identity is the `uuid`** (no generator). The physical PK `id BIGSERIAL` is not mapped; to sort by it, use a native query
    with `ResultSetMappingBuilder` (example in `DoctrineTeamRepository::findByStore`).
12. **Tests:** `tests/Functional/Runtime/OrmLongRunningTest` must stay green. An aggregate with a new particularity
    (child collection, new type) gets a case there.

## Commands

`make test [filter]`, `make stan`, `make deptrac`, `make cs-fix`, `make console <cmd>`, `make db-reset`,
`make make-migration CreateActivateTables` (new migration with a descriptive name; the class name is the version stored in the database).
Dev credentials (after `make go-hard`): `owner@vitrineia.test` / `vitrineia123` and `manager@vitrineia.test` / `vitrineia123`.
