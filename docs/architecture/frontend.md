# Frontend (`apps/app`)

Merchant dashboard in **Next.js 16 (App Router)**, **React 19**, **strict TypeScript** and **Tailwind CSS v4**, with pnpm. Decision in [ADR 0004](../adr/0004-nextjs-frontend.md); authentication in [ADR 0005](../adr/0005-autenticacao.md). Day-to-day rules for agents: [`apps/app/CLAUDE.md`](../../apps/app/CLAUDE.md).

## Structure

```
apps/app/
├── src/app/
│   ├── layout.tsx              # root: Inter, metadata, <Providers>
│   ├── globals.css             # design tokens
│   ├── (site)/                 # public website (ADR 0009): landing at /, terms, privacy; its own menu and footer
│   ├── sitemap.ts, robots.ts   # website SEO
│   ├── (auth)/                 # public, split-screen layout with brand panel
│   │   └── login (+ cadastro, verificar-email, esqueci-senha, redefinir-senha in spec #14)
│   ├── (dashboard)/            # logged-in area: <RequireAuth> + <DashboardShell>
│   │   ├── painel/             # Overview (DASHBOARD_HOME, destination after login)
│   │   ├── clientes             # customer base shared by the products
│   │   ├── activate/{oportunidades,campanhas,resultados}   (Activate; /activate leads to oportunidades)
│   │   ├── intelligence, club   # "Em breve" (coming soon) products
│   │   ├── lojas/nova          # create store
│   │   └── configuracoes/{conta,equipe,seguranca}
│   ├── auth/callback/          # return from Google (spec #14/#16)
│   └── convite/[token]/        # accept invitation (spec #14)
├── src/components/{ui,layout,site,<feature>}
├── src/content/site/           # website copy and prices
├── src/lib/{api,auth}
├── Dockerfile                  # dev and prod targets (standalone)
└── .env.example                # NEXT_PUBLIC_API_URL
```

The app is essentially an **authenticated SPA**: pages are thin Server Components (metadata) that render Client Components. All store data comes from the API with Bearer; nothing sensitive is rendered on the Next server.

## UI and design system

- Our own primitives in the style of **shadcn/ui** in `src/components/ui` (Button, Input, Label, Card, Badge, Dialog, Table, Select, Avatar, DropdownMenu, Toaster/Sonner, Skeleton, Alert), built on **Radix** (`radix-ui`) for accessibility, `class-variance-authority` for variants and `lucide-react` for icons.
- **Tokens** in `src/app/globals.css`, as CSS variables exposed to Tailwind via `@theme inline`:

| Token | Value | Class |
| --- | --- | --- |
| background | `#28233E` | `bg-background` |
| surface | `#29253D` | `bg-surface` (cards, sidebar) |
| surface-raised / sunken | `#322D4A` / `#1F1B31` | menus, inputs |
| foreground | `#FFFFFF` | `text-foreground` |
| muted | `#B8B3C7` | `text-muted` |
| border | `#40394F` | `border-border` |
| primary / hover | `#F59E0B` / `#D97706` | `bg-primary`, `hover:bg-primary-hover` |
| primary-foreground | `#1C1830` | text on orange |
| success | `#22C55E` | `text-success` |
| danger / danger-text | `#EF4444` / `#F87171` | backgrounds/borders / error text |
| accent | `#7C5CFF` | purple details and gradients |

- **Contrast (WCAG AA):** muted 7.4:1, orange 7.0:1 and success 6.6:1 on the background. Text on orange is dark (8.0:1), because white on `#F59E0B` gives 2.2:1. The red `#EF4444` has 4.0:1 and is used only for backgrounds/borders; error text uses `#F87171` (5.4:1).
- Global **visible focus** (`:focus-visible` with an orange outline), "Pular para o conteúdo" (skip to content) link, `aria-invalid`/`aria-describedby` on fields.
- **Inter** font (`next/font`). Subtle purple/orange gradients (`bg-brand-gradient`, `bg-glow`).
- Dashboard layout: fixed sidebar on desktop and **drawer** (Radix Dialog) on mobile; topbar with store switcher and user menu; API status (`GET /health`) in the sidebar footer and on the Overview.

## API client (`src/lib/api`)

- `client.ts`: `fetch` with base `NEXT_PUBLIC_API_URL` (default `http://localhost:8000`), `credentials: 'include'`, `Accept: application/json`, JSON body and `Authorization: Bearer` with the in-memory token.
- `errors.ts`: every error response becomes `ApiError { status, code, message, details }` according to the contract's `Error` schema. Bodies in another format and network failures get local codes (`internal_error`, `unknown_error`, `network_error`) and a message in pt-BR.
- `types.ts`: manual mirror of `docs/api/openapi.yaml`. Contract changed → types change in the same PR.
- One file per resource (`auth.ts`, `me.ts`, `stores.ts`, `team.ts`, `invitations.ts`, `audit.ts`, `google.ts`, `health.ts`). Components do not call `fetch` directly.

## Authentication flow

```
Load the app ──▶ AuthProvider ──▶ POST /api/auth/refresh (HttpOnly cookie)
                                   ├─ 200 → token in memory → GET /api/me → authenticated
                                   └─ 401 → unauthenticated → RequireAuth sends to /login?redirectTo=…

Call with Bearer ──▶ 401 unauthenticated ──▶ refresh (single-flight) ──▶ retries once
                                              └─ refresh failed → clears token → onUnauthenticated → /login
```

- **Access token in memory only** (`tokenStore`). Reloading the page loses the token; the silent refresh restores the session from the `vitrineia_refresh` cookie (HttpOnly, `Path=/api/auth`), which JavaScript never reads.
- **Single-flight:** several calls getting a 401 at the same time share a single `POST /api/auth/refresh`. This is mandatory because the refresh token is rotating and reuse revokes the entire family (ADR 0005). Across tabs, when the browser supports it, the refresh is serialized with **Web Locks** (`navigator.locks`).
- Only a `401` with `code = unauthenticated` triggers a refresh; `invalid_credentials` (e.g. wrong current password) does not.
- CSRF: refresh and logout are `POST` with `Content-Type: application/json` (required by the backend).
- `AuthProvider` exposes `status`, `user`, `stores`, `activeStore`, `setActiveStore`, `can(permission)`, `login`, `logout`, `refresh` and `reloadMe`.
- **Active store:** id saved in `localStorage` (`vitrineia.activeStoreId`); it is not a secret. If the saved store is no longer in `/api/me`, the first one is used.
- **Permissions:** `can()` reads the active store's `permissions` from `/api/me`. Hiding/disabling actions is a convenience; the backend is always the authority.
- **Route guard:** `RequireAuth` in the `(dashboard)` group layout, on the client. There is no server middleware because Next cannot see the session (the refresh cookie has `Path=/api/auth` and the API's domain).
- `redirectTo` goes through `safeRedirect()`: only relative paths within the frontend itself (blocks `//host` and absolute URLs).

### Login with Google

1. The button calls `POST /api/auth/google/url` with `intent: "login"`, `redirectTo` and, if present, `invitationToken`; the frontend calls `window.location.assign(url)`.
2. Google returns to the API (`/api/auth/google/callback`), which sets the refresh cookie (login only) and redirects to `/auth/callback?status=…&intent=…&reason=…&redirectTo=…`.
3. At `/auth/callback`, with `status=success` the frontend calls `refresh()` (refresh + `/api/me`) and navigates to the saved `redirectTo` (or `/`). With `intent=link` there is no new session, but since the page reloaded, the in-memory token was lost: the same refresh + `/api/me` restores the session and brings the updated `googleLinked`. With `status=error` it shows a message per `reason` (`google_denied`, `invalid_state`, `email_not_verified`, `google_account_in_use`, `invitation_email_mismatch`, `provider_error`, `not_found`).
4. Linking in Settings › Account ("Configurações › Conta") uses `intent: "link"` (requires Bearer); unlinking is `DELETE /api/me/google` (`last_login_method` if it is the only method).

The API echoes the `redirectTo` sent to `POST /api/auth/google/url`. The frontend also saves the same path as a non-sensitive preference (`vitrineia.authRedirect`) before leaving, used only as a fallback. Both go through `safeRedirect()`.

## Tests

- **Vitest + Testing Library + jsdom**, files in `__tests__/` next to the code.
- The setup replaces `fetch` with a mock that fails: no test uses the real network. `src/test/http.ts` has `mockApi`, `jsonResponse`, `errorResponse`.
- `next/navigation` is mocked globally (`src/test/navigation.ts`).
- Minimum coverage: API client (single-flight refresh, single retry, error parsing), AuthProvider/RequireAuth, dashboard layout and main screens.

## Environment and build

- `NEXT_PUBLIC_API_URL` is embedded in the bundle **at build time** (public Next variable). For the `prod` image, pass `--build-arg NEXT_PUBLIC_API_URL=…`.
- `next.config.ts` uses `output: "standalone"`; the Dockerfile's `prod` target runs `node server.js` as a non-root user.
- `dev` target: `node:22-alpine` + corepack/pnpm, code mounted at `/var/www/app`, `node_modules` in a named volume, `pnpm dev --hostname 0.0.0.0 --port 3000`.
- Commands: `pnpm dev | lint | typecheck | test | build | format` (or `make app-*` in Docker).
