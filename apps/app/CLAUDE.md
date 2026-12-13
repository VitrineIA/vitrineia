# apps/app: regras locais para agentes

Painel do lojista em **Next.js 16 (App Router) + React 19 + TypeScript estrito + Tailwind CSS v4**, gerenciado com **pnpm**. Leia também o `CLAUDE.md` da raiz e `docs/architecture/frontend.md`.

> Next.js 16 tem mudanças em relação ao que você conhece. Na dúvida, consulte `node_modules/next/dist/docs/` antes de usar uma API.

## Estrutura

```
src/
├── app/
│   ├── layout.tsx            # raiz: fonte Inter, <Providers> (AuthProvider + Toaster)
│   ├── globals.css           # tokens de design (CSS vars + @theme do Tailwind)
│   ├── (auth)/               # páginas públicas com layout split-screen (login, cadastro...)
│   └── (dashboard)/          # área logada: <RequireAuth> + <DashboardShell> (sidebar/topbar)
├── components/
│   ├── ui/                   # primitivos no estilo shadcn/ui (Button, Input, Card, Dialog, Table...)
│   ├── layout/               # sidebar, topbar, seletor de loja, menu do usuário, status da API
│   └── <feature>/            # componentes de tela (ex.: overview/)
├── lib/
│   ├── api/                  # ÚNICO ponto de acesso à API (client, erros, tipos, recursos)
│   ├── auth/                 # AuthProvider, useAuth/usePermissions, RequireAuth
│   ├── storage.ts            # preferências não sensíveis (loja ativa)
│   └── utils.ts              # classNames(), datas pt-BR, safeRedirect()
└── test/                     # helpers de teste (mock de fetch, next/navigation, fixtures)
```

## Como adicionar uma página

1. Crie `src/app/(dashboard)/<rota>/page.tsx` (área logada) ou `src/app/(auth)/<rota>/page.tsx` (pública). Nunca recrie sidebar/topbar: o layout do grupo já aplica.
2. Deixe o `page.tsx` como Server Component fino (exporta `metadata`) e coloque a tela num Client Component em `src/components/<feature>/`.
3. Se usar `useSearchParams`, envolva o componente em `<Suspense>` no `page.tsx`.
4. Nova entrada de menu: `src/components/layout/nav-items.ts`.
5. Estados obrigatórios: carregando (`Skeleton`), vazio (`EmptyState`), erro (`Alert`), sucesso (`toast`) e **sem permissão** (`useAuth().can('perm')`).
6. Formulários: zod no cliente + `error.details` de 422 exibidos por campo (`FormField error=`).
7. Textos em pt-BR, tom direto, sem prometer resultado financeiro.

## Cliente de API

```ts
import { api } from "@/lib/api/client";
import { isApiErrorCode } from "@/lib/api/errors";

const me = await api.get<Me>("/api/me");                      // Bearer + refresh automático
await api.post("/api/auth/login", body, { auth: false });      // rota pública: sem Bearer/refresh
```

- Crie funções por recurso em `src/lib/api/<recurso>.ts`; componentes não chamam `fetch` direto.
- Tipos em `src/lib/api/types.ts` **espelham** `docs/api/openapi.yaml`. Mudou o contrato? Atualize os tipos no mesmo PR.
- Erros chegam como `ApiError` (`status`, `code`, `message`, `details`). Trate por `code`, nunca pela mensagem.
- Access token **só em memória** (`tokenStore`). Proibido `localStorage`/`sessionStorage` para tokens (o ESLint bloqueia o acesso direto; use `src/lib/storage.ts` para preferências).
- 401 `unauthenticated` dispara refresh silencioso single-flight e repete a chamada uma vez.

## Design system

- Dark-first. Cores **só por token**: `bg-background`, `bg-surface`, `bg-surface-raised`, `text-foreground`, `text-muted`, `border-border`, `bg-primary`/`text-primary-foreground`, `text-success`, `text-danger-text`, `bg-danger`.
- Texto sobre laranja usa `text-primary-foreground` (escuro). Texto de erro usa `text-danger-text` (o `danger` puro não passa contraste AA em texto pequeno).
- Foco visível em tudo que é interativo (o `:focus-visible` global já cobre; não remova `outline`).
- Ícones: `lucide-react`. Primitivos acessíveis: `radix-ui`.

## Testes

- Vitest + Testing Library + jsdom. Arquivos `*.test.ts(x)` em `__tests__/` ao lado do código.
- **Nenhuma chamada de rede real**: o setup substitui `fetch` por um mock que falha. Use `mockApi({ "GET /api/me": () => jsonResponse(...) })` de `src/test/http.ts`.
- `next/navigation` é mockado globalmente; ajuste `navigation.pathname`/`searchParams`/`params` e verifique `navigation.router.replace`.
- Para telas logadas, use `MockAuthProvider` com fixtures de `src/test/fixtures.ts`.

## Telas de IAM (spec #14)

- Públicas em `(auth)`: `/login`, `/cadastro`, `/verificar-email`, `/esqueci-senha`, `/redefinir-senha`, `/auth/callback` (Google), `/convite/[token]`.
- Logadas: `/lojas/nova`, `/configuracoes/{conta,equipe,seguranca}`.
- Mensagens por `error.code` em `src/lib/messages.ts`; rótulos (papéis, auditoria, motivos do Google) em `src/lib/labels.ts`.
- Para testar ponta a ponta: `make go-hard` sobe a API em `http://localhost:8000` com o seed de dev (usuários `owner@` e `manager@vitrineia.test`; senha no seed do backend).

## Comandos

```bash
pnpm dev          # http://localhost:3000 (NEXT_PUBLIC_API_URL, padrão http://localhost:8000)
pnpm lint         # ESLint (config do Next + Prettier)
pnpm typecheck    # tsc --noEmit
pnpm test         # Vitest
pnpm build        # build de produção (output standalone)
pnpm format       # Prettier
```

Antes de abrir PR: `pnpm lint && pnpm typecheck && pnpm test && pnpm build`. No Docker: `make app-lint`, `make app-test`, `make app-build`.
