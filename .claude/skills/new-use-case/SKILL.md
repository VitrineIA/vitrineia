---
name: new-use-case
description: Create a use case (command or query) in a backend bounded context, with domain, handler, persistence, HTTP endpoint, tests and OpenAPI contract. Use for any new API operation.
---

# New use case

Living reference: `modules/IAM/Application/Command/RegisterUser*.php` and `modules/IAM/Presentation/Http/RegisterAction.php`.

1. **Domain** (`Domain/`): a method on the aggregate that validates the invariant, changes the state and calls `recordEvent(new SomethingHappened(...))`. Domain exceptions extend `Modules\Shared\Domain\DomainException` with a stable `errorCode()` (becomes `error.code` in the API).
2. **Command** (`Application/Command/DoSomething.php`): `final readonly class` with primitive data only.
3. **Handler** (`DoSomethingHandler.php`): extends `EventDispatchingHandler`, receives repositories/services by interface, executes inside `$this->transaction->run(fn () => ...)`, saves, calls `$this->dispatchEvents($aggregate)` and returns an id/DTO.
4. **Persistence** (ADR 0007): method on the repository (interface in Domain, `Doctrine…Repository` implementation in Infrastructure, with the ORM). New field = mapping in `Infrastructure/Persistence/Doctrine/mapping/*.orm.xml` (+ a type in `Doctrine/Type` if it is a value object). Read/list query = DBAL in the query handler. If the schema changes, run `make make-migration CreateXxxTables` (PascalCase name saying what it does: `AddPhoneToIamUsers`, `CreateActivateTables`) and write explicit SQL. **Before finishing, check the 12 "Doctrine ORM on Swoole" rules in `apps/core/CLAUDE.md`**: in particular, save every aggregate you changed, do not keep an entity in a service property and do not catch a `flush` error in order to continue.
5. **HTTP** (`Presentation/Http/DoSomethingAction.php`): invokable controller with `#[Route]`, input validated by `InputValidator`, `#[RequiresPermission]` if it is a store route, response through `JsonResponder`.
6. **Tests**:
   - `tests/Unit/<BC>/Domain/...` for each aggregate rule (no kernel).
   - `tests/Unit/<BC>/Application/...` with in-memory repositories (`tests/Support/InMemory…`).
   - `tests/Functional/<BC>/...` with `ApiTestCase` covering success, validation, permission and cross-tenant access.
7. **Contract**: update `docs/api/openapi.yaml`.
8. Full names (`$entityManager`, `$exception`, `$member`), per the "Naming" rule in the root `CLAUDE.md`: `make stan` rejects abbreviations.
9. `make test && make lint`.
