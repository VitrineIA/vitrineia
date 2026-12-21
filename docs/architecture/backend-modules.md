# Backend: modular monolith with DDD

The backend (`apps/core`) is a single Symfony 7.4 LTS application on Swoole, organized into modules that correspond to **bounded contexts**. The model follows the reference project [`sahdoio/guesthub`](https://github.com/sahdoio/guesthub), adapted from Laravel to Symfony. See [ADR 0003](../adr/0003-modular-monolith-ddd.md) and [ADR 0007](../adr/0007-persistencia-orm.md).

## Structure

```
apps/core/
├── bin/console
├── config/                      # Symfony configuration (packages, routes, services)
├── migrations/                  # Doctrine Migrations (Version<timestamp>_<WhatItDoes>.php, via make make-migration)
├── public/index.php             # Entry point: Symfony Runtime → Swoole
├── src/Kernel.php               # App\ namespace (kernel only)
├── modules/                     # Modules\ namespace
│   ├── Shared/                  # Shared Kernel
│   │   ├── Domain/              # AggregateRoot, Entity, ValueObject, Identity, DomainEvent, Email, Clock
│   │   ├── Application/         # EventDispatcher, TransactionManager, EventDispatchingHandler, BaseData
│   │   ├── Infrastructure/      # Doctrine (types, transaction), Messenger, TenantContext, Clock, cross-cutting HTTP security
│   │   └── Presentation/        # JsonResponder, ApiException, input validation
│   ├── IAM/                     # Identity and Access Management
│   │   ├── Domain/
│   │   │   ├── User.php, Team.php, Invitation.php     # Aggregates
│   │   │   ├── ValueObject/     # UserId, Role, Permission, HashedPassword...
│   │   │   ├── Repository/      # Interfaces
│   │   │   ├── Service/         # Domain service interfaces (PasswordHasher, ...)
│   │   │   ├── Event/           # Domain events
│   │   │   └── Exception/
│   │   ├── Application/
│   │   │   ├── Command/         # RegisterUser.php + RegisterUserHandler.php
│   │   │   └── Query/           # GetMe.php + GetMeHandler.php
│   │   ├── Infrastructure/
│   │   │   ├── Persistence/     # Doctrine*Repository + Doctrine/mapping (XML) + Doctrine/Type
│   │   │   ├── Integration/     # Public API for other BCs (ACL)
│   │   │   ├── Listeners/       # Reactions to events (audit, emails, integration)
│   │   │   ├── Security/        # JWT authenticator, voters, Google OIDC
│   │   │   └── Services/        # Implementations (hasher, mailer, tokens)
│   │   └── Presentation/Http/   # Actions (one invokable controller per route) + Presenters
│   ├── Integration/             # Nuvemshop: connection, import, webhooks, data mirror (ADR 0014)
│   └── Store/                   # Stores (tenant)
└── tests/
    ├── Unit/<Module>/           # Domain and application, no framework
    ├── Integration/<Module>/    # Repositories with a real PostgreSQL
    └── Functional/<Module>/     # End-to-end HTTP (KernelBrowser)
```

## Layers

- **Domain**: aggregates, entities, value objects, repository and service interfaces, events and exceptions. **Zero** Symfony/Doctrine imports.
- **Application**: one `Command` + `CommandHandler` pair per write use case, `Query` + `QueryHandler` for reads. Handlers orchestrate the domain inside `TransactionManager::run()` and dispatch the aggregate's events (`EventDispatchingHandler`). They return ids or DTOs, never entities, to the HTTP layer.
- **Infrastructure**: implementations (ORM repositories, DBAL reads, hashing, email, JWT, Google), listeners, integration with other BCs.
- **Presentation**: thin HTTP actions. They validate input, call the handler and use a Presenter to build the response.

## Communication between bounded contexts (Anti-Corruption Layer)

- A BC **never** imports another BC's `Domain` or `Application`.
- Synchronous reads: the consuming BC defines an interface (Gateway) in its own `Domain`/`Application`; the adapter in `Infrastructure` calls the supplying BC's **Integration API** (`Modules\IAM\Infrastructure\Integration\...`).
- Reactions: the supplying BC publishes **integration events** (`Modules\<BC>\Infrastructure\IntegrationEvent\...`); the consumer listens in `Infrastructure/Listeners`.
- Boundaries are enforced by **Deptrac** (`apps/core/deptrac.yaml`) in CI.

## Persistence

- **Writes:** Doctrine ORM, one repository per aggregate (`Doctrine…Repository`). XML mapping in `Infrastructure`; the domain knows nothing about Doctrine. The ORM reconstitutes objects without calling the constructor (no events).
- **Reads:** listings, reports and dashboards with DBAL in the query handlers.
- An aggregate's children (e.g. `Member`, `ExternalIdentity`) are entities of their own synchronized by the repository, with no `Collection` in the domain.
- Rules for using the ORM on Swoole: `apps/core/CLAUDE.md`.
- Internal `id BIGSERIAL` + external `uuid` (v7). Tables prefixed by module.

## Multi-tenancy

- The store (`Store`) is the tenant. Store routes follow `/api/stores/{storeId}/...`.
- `TenantContext` is populated by a listener after authentication, which requires an active membership (otherwise **404**).
- Permissions are checked with the `#[RequiresPermission(Permission::X)]` attribute on the action, evaluated by a Voter.
- Every repository of store data receives `StoreId` explicitly.

## Swoole precautions (persistent process)

- Services do not keep request state; those that do implement `Symfony\Contracts\Service\ResetInterface` (`TenantContext`, audit context). The kernel calls `reset()` between requests.
- The `EntityManager` is cleared (`clear`) between requests and recreated if an error closed it; rollback also clears it. The connection is checked and reopened if it drops. Rules in `apps/core/CLAUDE.md`.
- Functional tests (`LongRunningProcessTest`, `OrmLongRunningTest`) ensure that user, tenant and entities do not leak between requests on the same kernel.
- Workers are recycled (`max_request`) and Messenger consumers run as separate processes.

## Creating a new use case

1. Domain: a method on the aggregate that protects the invariant and records the event.
2. `Application/Command/DoSomething.php` (readonly DTO) and `DoSomethingHandler.php`.
3. If new persistence is needed: interface in `Domain/Repository`, `Doctrine…Repository` repository + XML mapping (and a DBAL type for a new value object), migration.
4. Action in `Presentation/Http`, attribute route, `#[RequiresPermission]` if it is a store route.
5. Tests: domain unit, handler unit (in-memory repository) and functional HTTP.
6. Update `docs/api/openapi.yaml`.

The `.claude/skills/new-use-case` skill automates this process for agents.
