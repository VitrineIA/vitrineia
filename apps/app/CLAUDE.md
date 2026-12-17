# apps/app: local rules for agents

Public website (landing, terms, privacy) and merchant dashboard in **Next.js 16 (App Router) + React 19 + strict TypeScript + Tailwind CSS v4**, managed with **pnpm**. Also read the root `CLAUDE.md` and `docs/architecture/frontend.md`.

> Next.js 16 has changes compared to what you know. When in doubt, check `node_modules/next/dist/docs/` before using an API.

## Structure

```
src/
├── app/
│   ├── layout.tsx            # root: Inter font, <Providers> (AuthProvider + Toaster)
│   ├── globals.css           # design tokens (CSS vars + Tailwind @theme)
│   ├── (site)/               # public website: landing at /, /termos, /privacidade (its own menu and footer)
│   ├── (auth)/               # public pages with split-screen layout (login, sign-up...)
│   ├── (dashboard)/          # logged-in area: <RequireAuth> + <DashboardShell>; overview at /painel
│   └── sitemap.ts, robots.ts # website SEO
├── components/
│   ├── ui/                   # shadcn/ui-style primitives (Button, Input, Card, Dialog, Table...)
│   ├── layout/               # sidebar, topbar, store switcher, user menu, API status
│   ├── site/                 # menu, footer, landing sections, legal page
│   └── <feature>/            # screen components (e.g. overview/)
├── content/site/             # ALL website copy: landing.ts, products.ts, pricing.ts, legal.ts
├── lib/
│   ├── api/                  # ONLY access point to the API (client, errors, types, resources)
│   ├── auth/                 # AuthProvider, useAuth/usePermissions, RequireAuth
│   ├── routes.ts             # DASHBOARD_HOME (/painel)
│   ├── site-links.ts         # website links and NEXT_PUBLIC_SITE_URL
│   ├── storage.ts            # non-sensitive preferences (active store)
│   └── utils.ts              # classNames(), pt-BR dates, safeRedirect()
└── test/                     # test helpers (fetch mock, next/navigation, fixtures)
```

## How to add a page

1. Create `src/app/(dashboard)/<route>/page.tsx` (logged-in area), `src/app/(auth)/<route>/page.tsx` (authentication) or `src/app/(site)/<route>/page.tsx` (public website, see "Public website"). Never recreate the sidebar/topbar: the group layout already applies them.
2. Keep `page.tsx` as a thin Server Component (exports `metadata`) and put the screen in a Client Component in `src/components/<feature>/`.
3. If you use `useSearchParams`, wrap the component in `<Suspense>` in `page.tsx`.
4. New menu entry: `src/components/layout/nav-items.ts`. **The menu is grouped by product** (spec #27): a product's screen goes into its `items` in `PRODUCT_NAV`, with a route under the product slug (`/activate/campanhas`), `metadata.title` as "Screen · Product" and `<ComingSoon product=...>`/`PageHeader eyebrow` showing the product. Only what belongs to all of them ("Visão geral", "Clientes", "Configurações") stays outside the groups. Product name, tagline and icon come from `content/site/products.ts` and `components/product-icon.tsx`, the same ones used by the website.
5. Required states: loading (`Skeleton`), empty (`EmptyState`), error (`Alert`), success (`toast`) and **no permission** (`useAuth().can('perm')`).
6. Forms: zod on the client + `error.details` from 422 responses shown per field (`FormField error=`).
7. Copy in pt-BR, direct tone, with no promises of financial results.

## API client

```ts
import { api } from "@/lib/api/client";
import { isApiErrorCode } from "@/lib/api/errors";

const me = await api.get<Me>("/api/me");                      // Bearer + automatic refresh
await api.post("/api/auth/login", body, { auth: false });      // public route: no Bearer/refresh
```

- Create functions per resource in `src/lib/api/<resource>.ts`; components do not call `fetch` directly.
- Types in `src/lib/api/types.ts` **mirror** `docs/api/openapi.yaml`. Contract changed? Update the types in the same PR.
- Errors arrive as `ApiError` (`status`, `code`, `message`, `details`). Handle them by `code`, never by message.
- Access token **in memory only** (`tokenStore`). `localStorage`/`sessionStorage` are forbidden for tokens (ESLint blocks direct access; use `src/lib/storage.ts` for preferences).
- A 401 `unauthenticated` triggers a single-flight silent refresh and retries the call once.

## Design system

- Dark-first. Colors **only through tokens**: `bg-background`, `bg-surface`, `bg-surface-raised`, `text-foreground`, `text-muted`, `border-border`, `bg-primary`/`text-primary-foreground`, `text-success`, `text-danger-text`, `bg-danger`.
- Text on orange uses `text-primary-foreground` (dark). Error text uses `text-danger-text` (plain `danger` does not meet AA contrast for small text).
- Visible focus on everything interactive (the global `:focus-visible` already covers it; do not remove `outline`).
- Icons: `lucide-react`. Accessible primitives: `radix-ui`.

## Tests

- Vitest + Testing Library + jsdom. `*.test.ts(x)` files in `__tests__/` next to the code.
- **No real network calls**: the setup replaces `fetch` with a mock that fails. Use `mockApi({ "GET /api/me": () => jsonResponse(...) })` from `src/test/http.ts`.
- `next/navigation` is mocked globally; adjust `navigation.pathname`/`searchParams`/`params` and check `navigation.router.replace`.
- For logged-in screens, use `MockAuthProvider` with fixtures from `src/test/fixtures.ts`.

## Public website (specs #23 and #25, ADR 0009)

- `/` is the landing page; the dashboard starts at `/painel` (`DASHBOARD_HOME`). Never use `"/"` as the destination after login, invitation or store creation: use `DASHBOARD_HOME`.
- **Copy lives in `src/content/site/`**, not in the components. A price changed? Only `pricing.ts`. New menu item? `navigation` in `landing.ts`, with the section with the same `id` on the page (a test checks this).
- **No promises of results:** nothing like "increase your sales by X%", made-up statistics or "incremental revenue" for attributed revenue. Examples with numbers are marked as illustrative. The `content/site/__tests__/copy-rules.test.ts` test blocks the v1 phrases.
- **Prices** follow the product document and are launch prices. Do not publish the full bundle while it has no price.
- **Legal pages** (`legal.ts`) need legal review before significant changes; update `lastUpdated` when the text changes.
- Website pages are prerendered Server Components; the only Client Component is the menu (`SiteHeader`, which uses `useAuth()` to show "Ir para o painel").
- Accessibility: one `h1` per page, sections with `aria-labelledby`, decorative icons with `aria-hidden`.
- SEO: each page exports `metadata` with `description` and `alternates.canonical`; new pages go into `sitemap.ts`. Dashboard routes go in the `disallow` of `robots.ts`.
- Analytics, pixels and marketing cookies require consent (LGPD) and their own spec.

## IAM screens (spec #14)

- Public, in `(auth)`: `/login`, `/cadastro`, `/verificar-email`, `/esqueci-senha`, `/redefinir-senha`, `/auth/callback` (Google), `/convite/[token]`.
- Logged in: `/painel`, `/lojas/nova`, `/configuracoes/{conta,equipe,seguranca}`.
- Messages by `error.code` in `src/lib/messages.ts`; labels (roles, audit, Google reasons) in `src/lib/labels.ts`.
- To test end to end: `make go-hard` starts the API at `http://localhost:8000` with the dev seed (users `owner@` and `manager@vitrineia.test`; password in the backend seed).

## Commands

```bash
pnpm dev          # http://localhost:3000 (website) and /painel (NEXT_PUBLIC_API_URL, default http://localhost:8000)
pnpm lint         # ESLint (Next config + Prettier)
pnpm typecheck    # tsc --noEmit
pnpm test         # Vitest
pnpm build        # production build (standalone output)
pnpm format       # Prettier
```

Before opening a PR: `pnpm lint && pnpm typecheck && pnpm test && pnpm build`. In Docker: `make app-lint`, `make app-test`, `make app-build`.
