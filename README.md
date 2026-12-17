<div align="center">

<img src="docs/assets/vitrineia-cart.png" width="96" alt="VitrineIA" />

# VitrineIA

**Sell more to the people who already know you.**

Intelligence, relationships and execution to turn an e-commerce customer base into new sales.

[![CI](https://github.com/VitrineIA/vitrineia/actions/workflows/ci.yml/badge.svg)](https://github.com/VitrineIA/vitrineia/actions/workflows/ci.yml)
![PHP](https://img.shields.io/badge/PHP-8.4-777BB4?logo=php&logoColor=white)
![Symfony](https://img.shields.io/badge/Symfony-7.4_LTS-000000?logo=symfony&logoColor=white)
![Swoole](https://img.shields.io/badge/runtime-Swoole-1C6EA4)
![Next.js](https://img.shields.io/badge/Next.js-React-000000?logo=nextdotjs&logoColor=white)
![PostgreSQL](https://img.shields.io/badge/PostgreSQL-17-4169E1?logo=postgresql&logoColor=white)

[Site](https://vitrineia.app) · [Project](https://github.com/orgs/VitrineIA/projects/1) · [Architecture](docs/architecture/overview.md) · [API](docs/api/openapi.yaml)

</div>

---

## What it is

VitrineIA is a commercial intelligence platform for e-commerce, starting with Brazilian stores on Nuvemshop. It consists of three products that share data and infrastructure and can be subscribed to separately:

| | Product | What it does |
| --- | --- | --- |
| 🎯 | **Activate** | Finds repurchase opportunities and runs authorized campaigns on WhatsApp. *First MVP.* |
| 🧠 | **Intelligence** | Explains store performance and recommends decisions, backed by evidence. |
| 💜 | **Club** | The store's own relationship club: portal, benefits, events and news. |

This repository is **v2**: a monorepo with the backend, the frontend and, in the future, the mobile app.

## Monorepo

```
vitrineia/
├── apps/
│   ├── core/      # API · Symfony 7.4 LTS + Swoole · modular monolith with DDD
│   ├── app/       # Website (landing) and merchant dashboard · Next.js + React + Tailwind
│   └── mobile/    # Reserved for a future Expo app
├── docs/          # Architecture, ADRs, API contract and specs
├── infra/         # Production: Terraform (Hostinger VPS), post-install and systemd
├── .claude/       # Skills and settings for coding agents
├── CLAUDE.md      # Project rules for agents (AGENTS.md points here)
├── docker-compose.yml
└── Makefile
```

## Getting started

Requirements: **Docker** and **Make**. (To run the frontend outside Docker: Node 22+ and pnpm.)

```bash
git clone git@github.com:VitrineIA/vitrineia.git && cd vitrineia
cp .env.example .env
make go
```

| Service | URL |
| --- | --- |
| Website (landing) | http://localhost:3000 |
| Dashboard | http://localhost:3000/painel |
| API (Symfony + Swoole) | http://localhost:8000 · `GET /health` |
| Mailpit (dev emails) | http://localhost:8025 |
| PostgreSQL | `localhost:5432` |

### Main commands

```bash
make help          # all commands
make go            # start everything: down → up → setup → migrations → workers
make go-hard       # reset the database, start everything and run the seed
make test          # backend tests (extra arguments are passed through)
make app-test      # frontend tests (website and dashboard)
make lint          # CS-Fixer, PHPStan, Deptrac and frontend lint
make sh            # shell in the API container
```

## Architecture in 30 seconds

- **Bounded contexts** in `apps/core/modules/<Context>` with `Domain` / `Application` / `Infrastructure` / `Presentation` layers, modeled on the reference project [guesthub](https://github.com/sahdoio/guesthub).
- **Framework-free domain.** Symfony and Doctrine (ORM with XML mapping) live only in the infrastructure layer.
- **Communication between contexts** through Integration APIs and events (Anti-Corruption Layer), enforced by **Deptrac** in CI.
- **Multi-tenant by store**, with roles (Owner, Manager) and granular permissions.
- **Swoole**: the kernel persists between requests, with tests ensuring that user and store do not leak from one request to another.
- **Auth**: email and password + **Google**, short-lived JWT and rotating refresh token in an HttpOnly cookie.

Read more:

- [Overview](docs/architecture/overview.md) · [Backend modules](docs/architecture/backend-modules.md) · [Frontend](docs/architecture/frontend.md)
- [ADRs](docs/adr/) · [IAM spec](docs/specs/iam.md) · [OpenAPI](docs/api/openapi.yaml)
- [Infrastructure and deployment](docs/infra/terraform.md)

## How we work

1. Every change starts as a **spec** (issue) in the [GitHub Project](https://github.com/orgs/VitrineIA/projects/1).
2. One branch per spec, with a PR linked to the issue (`Closes #N`).
3. CI must pass: tests, PHPStan, Deptrac, lint and the frontend build.
4. Coding agents follow [`CLAUDE.md`](CLAUDE.md) and the skills in [`.claude/skills`](.claude/skills).

## License

Proprietary. © VitrineIA. All rights reserved.
