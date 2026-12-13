# apps/app: regras locais para agentes

Site público (landing, termos, privacidade) e painel do lojista em **Next.js 16 (App Router) + React 19 + TypeScript estrito + Tailwind CSS v4**, gerenciado com **pnpm**. Leia também o `CLAUDE.md` da raiz e `docs/architecture/frontend.md`.

> Next.js 16 tem mudanças em relação ao que você conhece. Na dúvida, consulte `node_modules/next/dist/docs/` antes de usar uma API.

## Estrutura

```
src/
├── app/
│   ├── layout.tsx            # raiz: fonte Inter, <Providers> (AuthProvider + Toaster)
│   ├── globals.css           # tokens de design (CSS vars + @theme do Tailwind)
│   ├── (site)/               # site público: landing em /, /termos, /privacidade (menu e rodapé próprios)
│   ├── (auth)/               # páginas públicas com layout split-screen (login, cadastro...)
│   ├── (dashboard)/          # área logada: <RequireAuth> + <DashboardShell>; visão geral em /painel
│   └── sitemap.ts, robots.ts # SEO do site
├── components/
│   ├── ui/                   # primitivos no estilo shadcn/ui (Button, Input, Card, Dialog, Table...)
│   ├── layout/               # sidebar, topbar, seletor de loja, menu do usuário, status da API
│   ├── site/                 # menu, rodapé, seções da landing, página legal
│   └── <feature>/            # componentes de tela (ex.: overview/)
├── content/site/             # TODO o texto do site: landing.ts, products.ts, pricing.ts, legal.ts
├── lib/
│   ├── api/                  # ÚNICO ponto de acesso à API (client, erros, tipos, recursos)
│   ├── auth/                 # AuthProvider, useAuth/usePermissions, RequireAuth
│   ├── routes.ts             # DASHBOARD_HOME (/painel)
│   ├── site-links.ts         # links do site e NEXT_PUBLIC_SITE_URL
│   ├── storage.ts            # preferências não sensíveis (loja ativa)
│   └── utils.ts              # classNames(), datas pt-BR, safeRedirect()
└── test/                     # helpers de teste (mock de fetch, next/navigation, fixtures)
```

## Como adicionar uma página

1. Crie `src/app/(dashboard)/<rota>/page.tsx` (área logada), `src/app/(auth)/<rota>/page.tsx` (autenticação) ou `src/app/(site)/<rota>/page.tsx` (site público, ver "Site público"). Nunca recrie sidebar/topbar: o layout do grupo já aplica.
2. Deixe o `page.tsx` como Server Component fino (exporta `metadata`) e coloque a tela num Client Component em `src/components/<feature>/`.
3. Se usar `useSearchParams`, envolva o componente em `<Suspense>` no `page.tsx`.
4. Nova entrada de menu: `src/components/layout/nav-items.ts`. **O menu é agrupado por produto** (spec #27): tela de um produto entra no `items` dele em `PRODUCT_NAV`, com rota sob o slug do produto (`/activate/campanhas`), `metadata.title` "Tela · Produto" e `<ComingSoon product=...>`/`PageHeader eyebrow` mostrando o produto. Só o que é de todos (Visão geral, Clientes, Configurações) fica fora dos grupos. Nome, frase e ícone do produto vêm de `content/site/products.ts` e `components/product-icon.tsx`, os mesmos do site.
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

## Site público (specs #23 e #25, ADR 0009)

- A `/` é a landing; o painel começa em `/painel` (`DASHBOARD_HOME`). Nunca use `"/"` como destino depois de login, convite ou criação de loja: use `DASHBOARD_HOME`.
- **Texto mora em `src/content/site/`**, não nos componentes. Mudou um preço? Só `pricing.ts`. Novo item de menu? `navigation` em `landing.ts`, com a seção de mesmo `id` na página (um teste verifica).
- **Sem promessa de resultado:** nada de "aumente suas vendas em X%", estatística inventada ou "receita incremental" para receita atribuída. Exemplos com números são marcados como ilustrativos. O teste `content/site/__tests__/copy-rules.test.ts` barra as frases da v1.
- **Preços** seguem o documento de produto e são de lançamento. Não publique o pacote completo enquanto ele não tiver preço.
- **Páginas legais** (`legal.ts`) precisam de revisão jurídica antes de mudanças relevantes; atualize `lastUpdated` quando mudar o texto.
- Páginas do site são Server Components pré-renderizados; o único Client Component é o menu (`SiteHeader`, que usa `useAuth()` para mostrar "Ir para o painel").
- Acessibilidade: um `h1` por página, seções com `aria-labelledby`, ícones decorativos com `aria-hidden`.
- SEO: cada página exporta `metadata` com `description` e `alternates.canonical`; página nova entra em `sitemap.ts`. Rotas do painel ficam no `disallow` do `robots.ts`.
- Analytics, pixels e cookies de marketing exigem consentimento (LGPD) e uma spec própria.

## Telas de IAM (spec #14)

- Públicas em `(auth)`: `/login`, `/cadastro`, `/verificar-email`, `/esqueci-senha`, `/redefinir-senha`, `/auth/callback` (Google), `/convite/[token]`.
- Logadas: `/painel`, `/lojas/nova`, `/configuracoes/{conta,equipe,seguranca}`.
- Mensagens por `error.code` em `src/lib/messages.ts`; rótulos (papéis, auditoria, motivos do Google) em `src/lib/labels.ts`.
- Para testar ponta a ponta: `make go-hard` sobe a API em `http://localhost:8000` com o seed de dev (usuários `owner@` e `manager@vitrineia.test`; senha no seed do backend).

## Comandos

```bash
pnpm dev          # http://localhost:3000 (site) e /painel (NEXT_PUBLIC_API_URL, padrão http://localhost:8000)
pnpm lint         # ESLint (config do Next + Prettier)
pnpm typecheck    # tsc --noEmit
pnpm test         # Vitest
pnpm build        # build de produção (output standalone)
pnpm format       # Prettier
```

Antes de abrir PR: `pnpm lint && pnpm typecheck && pnpm test && pnpm build`. No Docker: `make app-lint`, `make app-test`, `make app-build`.
