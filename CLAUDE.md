# VitrineIA: rules for agents

Monorepo for VitrineIA v2, a commercial intelligence platform for e-commerce (products: Activate, Intelligence and Club). Read this entire file before changing anything. Details live in `docs/`; these are the rules that must not be broken.

## Map

| Path | What it is | Local rules |
| --- | --- | --- |
| `apps/core` | Symfony 7.4 LTS + Swoole API, PHP 8.4, DDD modular monolith | `apps/core/CLAUDE.md` |
| `apps/app` | Next.js (App Router) + React + Tailwind: public website (landing, terms, privacy) and merchant dashboard | `apps/app/CLAUDE.md` |
| `apps/mobile` | Reserved (Expo). Do not create anything here without a spec. | |
| `docs/architecture` | Overview, backend modules, frontend | |
| `docs/adr` | Decisions. New structural decision = new numbered ADR | |
| `docs/api/openapi.yaml` | API contract. **Source of truth between backend and frontend** | |
| `docs/specs` | Long specs (e.g. IAM) | |
| `infra/` | Production: Terraform (Hostinger VPS), post-install script, systemd units and VPS scripts | `docs/infra/terraform.md` |

## Commands

Everything runs in Docker through `make` (see `make help`):

- `make go` starts the environment; `make go-hard` resets the database and runs the seed.
- `make test [filter]`, `make lint`, `make stan`, `make deptrac`, `make cs-fix`.
- `make grum` runs what the pre-commit hook runs (GrumPHP in the container): CS Fixer, PHPStan, Deptrac and tests in parallel (paratest, one database per process). The hook lives in `.githooks/pre-commit`, and `make go` enables it (`make hooks`). Do not skip it with `--no-verify` to hide a failure.
- `main` only accepts merges through a PR with green CI (ruleset in `.github/rulesets/main.json`).
- `make app-test`, `make app-lint`, `make app-build` for the frontend (website and dashboard).
- `make console <command>` runs `bin/console` in the container.
- `make make-migration CreateActivateTables` creates `apps/core/migrations/Version<timestamp>_CreateActivateTables.php`. The timestamp sets the order (Doctrine sorts by class name); the suffix says what the migration does, in PascalCase (`AddPhoneToIamUsers`). Do not use `doctrine:migrations:generate` directly, since it generates only the number.

Never run `composer`/`php` directly on your machine: use the container (`make sh` or `make console`).

## Naming (backend and frontend)

Full names, no abbreviations: this is rule 6 of Object Calisthenics ("don't abbreviate") and Clean Code's "use intention-revealing names". The PSRs do not cover this (PSR-1 only talks about camelCase), so the rule is ours and CI enforces it.

- The name says what the thing is: `$entityManager`, not `$em`; `$connection`, not `$db`; `$exception`, not `$e`; `response`, not `res`; `classNames()`, not `cn()`.
- No single letters, not even in short callbacks or loops: `members.map((member) => ...)`, `catch (\Throwable $exception)`, `for ($attempt = 1; ...)`, `usort(..., fn ($first, $second) => ...)`.
- No single-letter suffixes to tell things apart: `$firstStore`/`$secondStore`, not `$storeA`/`$storeB`.
- Acronyms that are the real name are still fine: `id`, `url`, `uri`, `ip`, `json`, `html`, `jwt`, `uuid`, `api`.
- So are names imposed by the framework: `props`, `params`, `searchParams` (React/Next.js).
- Applies to variables, parameters, properties, methods and types. Does not apply to column/field names coming from the API or the database.
- **Backend:** the `Tools\PHPStan\DescriptiveNameRule` rule (`apps/core/tools/PHPStan`) runs in `make stan`. If a new abbreviation slips through, add it to `ABBREVIATIONS` with the suggested name and a case in the rule's test.
- **Frontend:** `unicorn/name-replacements` + `id-length` (minimum 3) in ESLint, run in `make app-lint`.

## Architecture rules (backend)

1. Bounded contexts in `apps/core/modules/<BC>/{Domain,Application,Infrastructure,Presentation}`, namespace `Modules\<BC>\...`.
2. `Domain` does not import Symfony, Doctrine or anything outside `Modules\Shared\Domain` (enforced by Deptrac, `Framework` layer).
3. A BC never imports another BC's `Domain`/`Application`. Use the Integration API (`Infrastructure/Integration`) or integration events. Deptrac fails CI if this happens.
4. Use case = `Application/Command/X.php` + `XHandler.php` (or `Query/`). The handler runs in `TransactionManager::run()` and dispatches the aggregate's events.
5. Persistence (ADR 0007): **writes** with Doctrine ORM (`Doctrine…Repository` repositories, XML mapping in `Infrastructure`, domain without Doctrine); **reads** (lists, reports) with DBAL. Tables are prefixed by module. Follow the rules for the ORM on Swoole in `apps/core/CLAUDE.md`; in short:
   - Save (`save()`) every aggregate you changed, and do not change what you are not going to save: `flush` writes everything that is dirty.
   - Never keep an entity in a service property; keep its ID.
   - An error in `flush` closes the `EntityManager`: let the exception bubble up, and do not keep using repositories in the same request.
   - Wrote SQL directly to an ORM table? Call `$entityManager->clear()` right after.
6. Store route: `/api/stores/{storeId}/...` + `#[RequiresPermission(Permission::X)]`. Check **permissions**, never role names.
7. **Swoole**: no request state in service properties. If unavoidable, implement `ResetInterface`.
8. AI proposes, the backend authorizes: consent rules, limits and permissions are deterministic and live in the backend.

## Frontend rules

- Consume the API only through the client in `apps/app/src/lib/api`. Types follow `docs/api/openapi.yaml`.
- Access token in memory, never in `localStorage`. Refresh through an HttpOnly cookie (ADR 0005).
- Visual identity: dark-first, purple `#28233E` and orange `#F59E0B` (tokens in `apps/app/src/app/globals.css`).
- Hiding actions the user has no permission for is a convenience; the backend is always the authority.

## Workflow

1. Every change starts from a spec issue in the VitrineIA v2 GitHub Project. If there is none, create the spec first (template `.github/ISSUE_TEMPLATE/spec.yml`).
2. Branch from `main` (`feat/…`, `fix/…`, `chore/…`, `docs/…`), with commits in the Conventional Commits format, in Portuguese or English.
3. Required tests: domain unit test for each invariant, functional HTTP test for each endpoint, component/page test on the frontend.
4. Changed the API? Update `docs/api/openapi.yaml` in the same PR.
5. Changed a decision? New ADR.
6. PR with `Closes #N`, the template checklist and green CI.

## Project skills

- `.claude/skills/implement-spec`: from issue to PR.
- `.claude/skills/new-bounded-context`: create a new module.
- `.claude/skills/new-use-case`: create a command or query with a test and an endpoint.
- `.claude/skills/frontend-page`: create a dashboard page following the design system.

## Don'ts

- Do not commit `.env` files, keys, tokens or Google/Stripe credentials.
- The repository is going to be public. Do not put in code, docs, commits, issues or PRs: real server IPs, account/VPS ids, paths from someone's machine, or customer or personal data. Use examples (`203.0.113.10`, `meusite.com.br`). Operational notes with real data live in `docs/private/`, which Git ignores. The "Segredos" (secrets) job (gitleaks, `.gitleaks.toml`) fails CI if something slips through.
- Do not run `terraform apply` or change production without explicit authorization from the account owner. Secrets never go into Terraform variables, user data or state (ADR 0010).
- Do not change migrations that are already merged: create a new one.
- Do not use `localStorage` for tokens, or `dangerouslySetInnerHTML` with user data.
- Do not promise financial results in product or website copy ("attributed revenue" is not "incremental revenue").
