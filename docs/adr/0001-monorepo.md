# ADR 0001: Monorepo com apps/

- **Status:** Aceito
- **Data:** 2026-12-12

## Contexto
A v2 terá backend, frontend web e, no futuro, um app mobile. Specs, documentação e regras para agentes precisam enxergar o sistema inteiro.

## Decisão
Um único repositório `VitrineIA/vitrineia` com `apps/core` (Symfony), `apps/app` (Next.js), `apps/mobile` (reservado para Expo) e `docs/` na raiz. Cada app mantém seu próprio gerenciador de pacotes e build. A raiz guarda Docker Compose, Makefile, CI e configuração agêntica.

## Consequências
- Uma mudança que cruza back e front cabe em um único PR.
- Agentes de código têm todo o contexto em um checkout.
- A CI precisa de filtros por caminho para não rodar tudo em toda mudança.
- Os repositórios antigos (`core.vitrineia.app`, `my.vitrineia.app` etc.) ficam como legado.
