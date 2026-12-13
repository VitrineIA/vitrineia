# ADR 0004: Frontend web em Nuxt

- **Status:** Aceito
- **Data:** 2026-12-12
- **Substitui:** a decisão de Next.js registrada no Notion em 2026-12-10

## Contexto
O frontend inclui o painel do lojista e, depois, portais públicos (ex.: Club em `<loja>.club.vitrineia.app`) que se beneficiam de SSR.

## Decisão
`apps/app` em Nuxt (Vue 3, TypeScript), consumindo a API do `apps/core`. Hospedagem a definir (Vercel, Node na VPS ou Cloudflare), mantendo a recomendação de custo do documento de produto.

## Consequências
- O app mobile futuro (Expo/React) não compartilhará componentes com o web; compartilhamento fica restrito a contratos de API (ex.: tipos gerados a partir de OpenAPI).
- Design system com os tokens da landing atual (dark-first, roxo e laranja).
