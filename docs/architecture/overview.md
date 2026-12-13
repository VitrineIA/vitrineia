# Visão de arquitetura

## Stack

| Camada | Tecnologia | Status |
| --- | --- | --- |
| Backend | Symfony (PHP 8.4+) | Definido |
| Runtime do backend | Swoole, via Symfony Runtime | Definido (ver [ADR 0002](../adr/0002-symfony-swoole.md)) |
| Frontend web | Nuxt (Vue 3, TypeScript) | Definido (ver [ADR 0004](../adr/0004-nuxt-frontend.md)) |
| Mobile | Expo (React Native) | Futuro; pasta reservada |
| AI Engineering | Neuron AI | Definido no documento de produto |
| Banco de dados | PostgreSQL | Proposta |
| Mensageria/jobs | Symfony Messenger | Proposta; transporte a definir |
| Containers | Docker / Docker Compose | Proposta |

> O documento de produto no Notion ainda cita FrankenPHP e Next.js. A decisão atual é **Swoole** e **Nuxt**; o Notion deve ser atualizado.

## Monorepo

```
vitrineia/
├── apps/
│   ├── core/          # API Symfony (monolito modular)
│   ├── app/           # Painel do lojista e portais (Nuxt)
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

Cada app é independente em dependências e build (Composer em `apps/core`, pnpm em `apps/app`). A raiz orquestra ambiente local, CI e regras de agentes. Ver [ADR 0001](../adr/0001-monorepo.md).

## Fluxo de alto nível

```
Nuxt (apps/app) ──HTTPS/JSON──▶ API Symfony (apps/core, Swoole)
                                  ├── PostgreSQL
                                  ├── Messenger workers (processos separados)
                                  └── Provedores externos (Nuvemshop, WhatsApp, Stripe, IA)
```

## Princípios

- **Monolito modular com DDD:** cada bounded context é um módulo com fronteiras explícitas. Ver [módulos do backend](backend-modules.md).
- **Multi-tenant:** a loja é o tenant. Todo dado de negócio é isolado por loja, e o isolamento é verificado no backend.
- **IA propõe, backend autoriza:** regras determinísticas (consentimento, limites, permissões) sempre no backend.
- **Specs antes do código:** toda feature nasce como spec no GitHub Project, com critérios de aceite.
