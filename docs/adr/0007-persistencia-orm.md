# ADR 0007: Writes with Doctrine ORM (pure domain, XML mapping) and reads with DBAL

- **Status:** Accepted (supersedes [ADR 0006](0006-persistencia-dbal.md))
- **Date:** 2026-12-13
- **Spec:** #21

## Context
ADR 0006 chose DBAL with handwritten SQL to avoid `EntityManager` state on Swoole (persistent process).
The team prefers ORM repositories: less repeated SQL, automatically detected changes and a path that
everyone who works with Symfony knows. The risk on Swoole is real, but known and manageable:
the identity map and the unit of work must be cleared between requests, and an `EntityManager` closed by an error must be replaced.

Performance cost measured for our profile (saving or loading a few aggregates per request): negligible.
Metadata and proxies stay in memory per worker; `clear()` only empties arrays. The ORM is only heavy on large lists,
which do not go through it (see Decision).

## Decision
- **Writes (aggregates) with Doctrine ORM 3.** `Doctrine…Repository` repositories in `Infrastructure`.
- **The domain remains pure PHP.** XML mapping in `modules/<BC>/Infrastructure/Persistence/Doctrine/mapping`.
  Value objects become custom DBAL types in `…/Persistence/Doctrine/Type` (`store_id`, `user_id`, `email`, `utc_datetime`…).
  No Doctrine `Collection` in the domain: an aggregate's children (Members, ExternalIdentities) are entities of their own,
  loaded and synchronized by the repository.
- **Reads (listings, reports, dashboards) with DBAL** in the query handlers, as is already the case today. Simple CQRS.
- **No ORM associations between modules** and no lazy loading between aggregates: reference by ID.
- **Cleanup on Swoole:** the DoctrineBundle registry has the `kernel.reset` tag. Between requests it calls `clear()`
  on the open `EntityManager` and recreates any that is closed. `DoctrineTransactionManager` also calls `clear()` on rollback.
  `ConnectionGuard` still takes care of forgotten transactions and dropped connections.
- **Long-running process tests** (`tests/Functional/Runtime/OrmLongRunningTest`) lock in this behavior.
- The schema stays in handwritten migrations; the SQL of existing migrations did not change (they only gained a descriptive file name, e.g. `Version20261213000200_CreateIamTables`). The physical PK `id BIGSERIAL`
  is not mapped: the ORM identity is the `uuid`.

## Usage rules
They live in `apps/core/CLAUDE.md` ("Doctrine ORM on Swoole" section) for humans and agents. In short: always save what
changed, never keep an entity in a service property, do not continue after a flush error, `clear()` after
writing SQL to an ORM table, `utc_datetime` for dates.

## Consequences
- Less write SQL; state changes detected by the ORM.
- `flush()` writes **all** dirty entities, not just the repository's own: changing an aggregate without saving it is a bug.
- Child collections require synchronization code in the repository (removals before insertions, parent before children).
- The Messenger worker is also a long-running process: DoctrineBundle clears the `EntityManager` after each message.
