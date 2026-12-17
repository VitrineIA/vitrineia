---
name: new-bounded-context
description: Create a new bounded context (module) in the apps/core backend following the project's DDD model (inspired by guesthub). Use when starting a new domain such as Activate, Intelligence, Club or Billing.
---

# New bounded context

Name in PascalCase, e.g. `Activate`. Table prefix in short snake_case, e.g. `activate_`.

1. Create the folders:
   ```
   apps/core/modules/<BC>/
   ├── Domain/{ValueObject,Repository,Service,Event,Exception}
   ├── Application/{Command,Query}
   ├── Infrastructure/{Persistence,Integration,IntegrationEvent,Listeners,Services}
   └── Presentation/Http
   ```
2. Register the module:
   - `config/services.yaml`: a `Modules\<BC>\:` block with `resource: '../modules/<BC>/'` and exclusions for `Domain/` (entities and VOs are not services), same as the existing modules.
   - `config/routes.yaml`: import `../modules/<BC>/Presentation/Http/` with `type: attribute`.
   - `config/packages/doctrine.yaml`: under `orm.mappings`, a `<BC>` block (`type: xml`, `is_bundle: false`, `dir: '%kernel.project_dir%/modules/<BC>/Infrastructure/Persistence/Doctrine/mapping'`, `prefix: 'Modules\<BC>\Domain'`). Value object types in `Infrastructure/Persistence/Doctrine/Type`, registered in `dbal.types`.
3. Deptrac (`apps/core/deptrac.yaml`): add the `<BC>Domain`, `<BC>Application`, `<BC>Infrastructure`, `<BC>Presentation` layers and the rules (the domain depends only on `SharedDomain`, **without** `Framework`; the other layers include `Framework`; nothing from another BC except `*Integration`).
   Persistence follows ADR 0007 and the "Doctrine ORM on Swoole" rules in `apps/core/CLAUDE.md`: `Doctrine…Repository` repository with XML mapping, no ORM association with another BC, children synchronized by the repository.
4. If the BC needs data from another one: create a Gateway (interface) in the BC itself and an adapter in Infrastructure that calls the other BC's Integration API.
5. Document the context in `docs/architecture/backend-modules.md` (module list) and, if there is a structural decision, write an ADR.
6. `make deptrac` and `make test` must pass.
