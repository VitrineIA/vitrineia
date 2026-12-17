# ADR 0006: Persistence with Doctrine DBAL and reconstitution by Reflector

- **Status:** Superseded by [ADR 0007](0007-persistencia-orm.md) (writes with Doctrine ORM). Kept for history.
- **Date:** 2026-12-13

## Context
We follow the DDD model of the reference project `sahdoio/guesthub`: framework-free domain, aggregates with real invariants and repositories that do not leak infrastructure. We run on Swoole (persistent process).

## Decision
- Repositories implemented with **Doctrine DBAL** (explicit SQL), without an ORM.
- Aggregates are reconstituted from the database by **Reflectors** (`ReflectionClass::newInstanceWithoutConstructor`), as in guesthub, so that neither constructors nor events are triggered.
- Tables with `id BIGSERIAL` for joins/indexes and `uuid` (UUID v7) as the external identity; the domain only sees UUIDs.
- Each module owns its tables, which are prefixed (`iam_`, `store_`). No joins between modules.
- Migrations with Doctrine Migrations, in `migrations/` (core root), named by module.

## Consequences
- No identity map/EntityManager: no unit of work state surviving between requests on Swoole.
- More handwritten SQL, offset by small repositories and integration tests with a real PostgreSQL.
