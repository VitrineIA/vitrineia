# Architecture overview

## Stack

| Layer | Technology | Status |
| --- | --- | --- |
| Backend | Symfony 7.4 LTS (PHP 8.4) | Decided |
| Backend runtime | Swoole, via Symfony Runtime | Decided (see [ADR 0002](../adr/0002-symfony-swoole.md)) |
| Web frontend | Next.js + React (TypeScript) | Decided (see [ADR 0004](../adr/0004-nextjs-frontend.md)) |
| Mobile | Expo (React Native) | Future; folder reserved |
| AI Engineering | Neuron AI | Decided in the product document |
| Database | PostgreSQL 17, Doctrine ORM for writes and DBAL for reads | Decided (see [ADR 0007](../adr/0007-persistencia-orm.md)) |
| Messaging/jobs | Symfony Messenger, Doctrine transport (PostgreSQL) | Decided for the start |
| Authentication | Short-lived JWT + rotating refresh in a cookie, Google OIDC | Decided (see [ADR 0005](../adr/0005-autenticacao.md)) |
| Containers | Docker / Docker Compose | Decided |

> The runtime changed from FrankenPHP to **Swoole** on 2026-12-12; the frontend stays on **Next.js**. The product document in Notion already reflects this.

## Monorepo

```
vitrineia/
├── apps/
│   ├── core/          # Symfony API (modular monolith)
│   ├── app/           # Public website, merchant dashboard and portals (Next.js), see ADR 0009
│   └── mobile/        # Reserved (Expo), only .gitkeep
├── docs/
│   ├── architecture/  # Overview and conventions
│   ├── adr/           # Architecture Decision Records
│   └── specs/         # Detailed specs (mirrored in the issues)
├── .claude/           # Agent configuration (commands, skills, settings)
├── CLAUDE.md
├── AGENTS.md
├── docker-compose.yml
└── Makefile
```

Each app is independent in dependencies and build (Composer in `apps/core`, pnpm in `apps/app`). The root orchestrates the local environment, CI and agent rules. See [ADR 0001](../adr/0001-monorepo.md).

## High-level flow

```
Next.js (apps/app) ──HTTPS/JSON──▶ Symfony API (apps/core, Swoole)
                                  ├── PostgreSQL
                                  ├── Messenger workers (separate processes)
                                  └── External providers (Nuvemshop, WhatsApp, Stripe, AI)
```

## Principles

- **Modular monolith with DDD:** each bounded context is a module with explicit boundaries. See [backend modules](backend-modules.md).
- **Multi-tenant:** the store is the tenant. All business data is isolated by store, and the isolation is enforced in the backend.
- **AI proposes, the backend authorizes:** deterministic rules (consent, limits, permissions) always in the backend.
- **Specs before code:** every feature starts as a spec in the GitHub Project, with acceptance criteria.
