# VitrineIA

Monorepo da VitrineIA v2: inteligência comercial para e-commerce (Activate, Intelligence e Club).

> Status: **fase de especificação.** Ainda não há código de aplicação; o setup está descrito em `docs/` e nas specs do [GitHub Project](https://github.com/orgs/VitrineIA/projects/1).

## Estrutura planejada

```
vitrineia/
├── apps/
│   ├── core/      # Backend: Symfony + Swoole, monolito modular (DDD)
│   ├── app/       # Frontend web: Next.js (React)
│   └── mobile/    # Reservado para um futuro app Expo (vazio)
├── docs/          # Arquitetura, ADRs e specs
├── CLAUDE.md      # Regras para agentes (a criar, ver spec de configuração agêntica)
└── AGENTS.md
```

## Documentação

- [Visão de arquitetura](docs/architecture/overview.md)
- [Módulos do backend](docs/architecture/backend-modules.md)
- [Decisões (ADRs)](docs/adr/)
- [Specs](docs/specs/)

Documento de produto: Notion › Side Projects › VitrineIA.app.
