# Visão de arquitetura

## Stack

| Camada | Tecnologia | Status |
| --- | --- | --- |
| Backend | Symfony 7.4 LTS (PHP 8.4) | Definido |
| Runtime do backend | Swoole, via Symfony Runtime | Definido (ver [ADR 0002](../adr/0002-symfony-swoole.md)) |
| Frontend web | Next.js + React (TypeScript) | Definido (ver [ADR 0004](../adr/0004-nextjs-frontend.md)) |
| Mobile | Expo (React Native) | Futuro; pasta reservada |
| AI Engineering | Neuron AI | Definido no documento de produto |
| Banco de dados | PostgreSQL 17, Doctrine ORM na escrita e DBAL na leitura | Definido (ver [ADR 0007](../adr/0007-persistencia-orm.md)) |
| Mensageria/jobs | Symfony Messenger, transporte Doctrine (PostgreSQL) | Definido para o início |
| Autenticação | JWT curto + refresh rotativo em cookie, Google OIDC | Definido (ver [ADR 0005](../adr/0005-autenticacao.md)) |
| Containers | Docker / Docker Compose | Definido |

> O runtime mudou de FrankenPHP para **Swoole** em 2026-12-12; o frontend segue em **Next.js**. O documento de produto no Notion já reflete isso.

## Monorepo

```
vitrineia/
├── apps/
│   ├── core/          # API Symfony (monolito modular)
│   ├── app/           # Painel do lojista e portais (Next.js)
│   ├── website/       # Site institucional estático (Next.js), ver ADR 0008
│   └── mobile/        # Reservado (Expo), apenas .gitkeep
├── docs/
│   ├── architecture/  # Visão geral e convenções
│   ├── adr/           # Architecture Decision Records
│   └── specs/         # Specs detalhadas (espelhadas nas issues)
├── .claude/           # Configuração agêntica (comandos, skills, settings)
├── CLAUDE.md
├── AGENTS.md
├── docker-compose.yml
└── Makefile
```

Cada app é independente em dependências e build (Composer em `apps/core`, pnpm em `apps/app` e `apps/website`). A raiz orquestra ambiente local, CI e regras de agentes. Ver [ADR 0001](../adr/0001-monorepo.md).

## Fluxo de alto nível

```
Next.js (apps/app) ──HTTPS/JSON──▶ API Symfony (apps/core, Swoole)
                                  ├── PostgreSQL
                                  ├── Messenger workers (processos separados)
                                  └── Provedores externos (Nuvemshop, WhatsApp, Stripe, IA)
```

## Princípios

- **Monolito modular com DDD:** cada bounded context é um módulo com fronteiras explícitas. Ver [módulos do backend](backend-modules.md).
- **Multi-tenant:** a loja é o tenant. Todo dado de negócio é isolado por loja, e o isolamento é verificado no backend.
- **IA propõe, backend autoriza:** regras determinísticas (consentimento, limites, permissões) sempre no backend.
- **Specs antes do código:** toda feature nasce como spec no GitHub Project, com critérios de aceite.
