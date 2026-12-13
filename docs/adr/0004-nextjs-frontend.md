# ADR 0004: Frontend web em Next.js com React

- **Status:** Aceito
- **Data:** 2026-12-12
- **Confirma:** a decisão de Next.js registrada no Notion em 2026-12-10

## Contexto
O frontend inclui o painel do lojista e, depois, portais públicos (ex.: Club em `<loja>.club.vitrineia.app`) que se beneficiam de SSR.

## Decisão
`apps/app` em Next.js (React, TypeScript), consumindo a API do `apps/core`. Hospedagem inicial na Vercel; alternativas econômicas (Node na VPS, Coolify ou Cloudflare com OpenNext) seguem a recomendação do documento de produto. Atualização: o [ADR 0010](0010-infra-terraform.md) leva o front para a mesma VPS da API.

## Consequências
- O app mobile futuro (Expo/React Native) compartilha a linguagem e o ecossistema React com o web: hooks, cliente de API e tipos podem virar pacotes compartilhados no monorepo, se fizer sentido.
- Contratos de API tipados (ex.: tipos gerados a partir de OpenAPI) servem web e mobile.
- Design system com os tokens da landing atual (dark-first, roxo e laranja).
