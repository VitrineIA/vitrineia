---
name: frontend-page
description: Criar uma página ou fluxo no painel Next.js (apps/app) seguindo o design system da VitrineIA, o cliente de API tipado e as regras de permissão. Use para qualquer tela nova do painel.
---

# Nova página do painel

1. Rota em `apps/app/src/app/(dashboard)/<rota>/page.tsx` (área logada) ou `src/app/(auth)/...` (público). Use os layouts existentes, nunca recrie sidebar/topbar.
2. Dados: funções em `src/lib/api/<recurso>.ts` usando o `apiClient` (lida com Bearer, refresh silencioso e erros no formato da API). Tipos em `src/lib/api/types.ts`, alinhados com `docs/api/openapi.yaml`.
3. UI: componentes de `src/components/ui` (Button, Input, Card, Badge, Dialog, Table...). Cores só por tokens (`bg-surface`, `text-muted`, `bg-primary`...). Dark-first.
4. Estados obrigatórios: carregando, vazio, erro, sucesso e **sem permissão** (use `usePermissions().can('perm')`).
5. Formulários: validação no cliente com zod + exibição de `error.details` vindos da API.
6. Nomes por extenso, sem abreviação nem letra solta (`response`, `event`, `member`, `index`): regra "Nomes" do `CLAUDE.md` da raiz, verificada pelo ESLint.
7. Textos em português do Brasil, tom direto, sem prometer resultado financeiro.
8. Teste de componente com Testing Library em `__tests__` ao lado da página.
9. `pnpm lint && pnpm typecheck && pnpm test && pnpm build` em `apps/app`.
