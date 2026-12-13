# Frontend (`apps/app`)

Painel do lojista em **Next.js 16 (App Router)**, **React 19**, **TypeScript estrito** e **Tailwind CSS v4**, com pnpm. Decisão em [ADR 0004](../adr/0004-nextjs-frontend.md); autenticação em [ADR 0005](../adr/0005-autenticacao.md). Regras do dia a dia para agentes: [`apps/app/CLAUDE.md`](../../apps/app/CLAUDE.md).

## Estrutura

```
apps/app/
├── src/app/
│   ├── layout.tsx              # raiz: Inter, metadata, <Providers>
│   ├── globals.css             # tokens de design
│   ├── (site)/                 # site público (ADR 0009): landing em /, termos, privacidade; menu e rodapé próprios
│   ├── sitemap.ts, robots.ts   # SEO do site
│   ├── (auth)/                 # público, layout split-screen com painel de marca
│   │   └── login (+ cadastro, verificar-email, esqueci-senha, redefinir-senha na spec #14)
│   ├── (dashboard)/            # área logada: <RequireAuth> + <DashboardShell>
│   │   ├── painel/             # Visão geral (DASHBOARD_HOME, destino após login)
│   │   ├── clientes             # base compartilhada pelos produtos
│   │   ├── activate/{oportunidades,campanhas,resultados}   (Activate; /activate leva a oportunidades)
│   │   ├── intelligence, club   # produtos "Em breve"
│   │   ├── lojas/nova          # criar loja
│   │   └── configuracoes/{conta,equipe,seguranca}
│   ├── auth/callback/          # retorno do Google (spec #14/#16)
│   └── convite/[token]/        # aceitar convite (spec #14)
├── src/components/{ui,layout,site,<feature>}
├── src/content/site/           # textos e preços do site
├── src/lib/{api,auth}
├── Dockerfile                  # alvos dev e prod (standalone)
└── .env.example                # NEXT_PUBLIC_API_URL
```

O app é essencialmente um **SPA autenticado**: as páginas são Server Components finos (metadata) que renderizam Client Components. Todo dado de loja vem da API com Bearer; nada sensível é renderizado no servidor do Next.

## UI e design system

- Primitivos próprios no estilo **shadcn/ui** em `src/components/ui` (Button, Input, Label, Card, Badge, Dialog, Table, Select, Avatar, DropdownMenu, Toaster/Sonner, Skeleton, Alert), sobre **Radix** (`radix-ui`) para acessibilidade, `class-variance-authority` para variantes e `lucide-react` para ícones.
- **Tokens** em `src/app/globals.css`, como CSS variables expostas ao Tailwind via `@theme inline`:

| Token | Valor | Classe |
| --- | --- | --- |
| background | `#28233E` | `bg-background` |
| surface | `#29253D` | `bg-surface` (cards, sidebar) |
| surface-raised / sunken | `#322D4A` / `#1F1B31` | menus, inputs |
| foreground | `#FFFFFF` | `text-foreground` |
| muted | `#B8B3C7` | `text-muted` |
| border | `#40394F` | `border-border` |
| primary / hover | `#F59E0B` / `#D97706` | `bg-primary`, `hover:bg-primary-hover` |
| primary-foreground | `#1C1830` | texto sobre laranja |
| success | `#22C55E` | `text-success` |
| danger / danger-text | `#EF4444` / `#F87171` | fundos/bordas / texto de erro |
| accent | `#7C5CFF` | detalhes roxos e gradientes |

- **Contraste (WCAG AA):** muted 7,4:1, laranja 7,0:1 e sucesso 6,6:1 sobre o fundo. Texto sobre laranja é escuro (8,0:1), porque branco sobre `#F59E0B` dá 2,2:1. O vermelho `#EF4444` tem 4,0:1 e fica só para fundos/bordas; texto de erro usa `#F87171` (5,4:1).
- **Foco visível** global (`:focus-visible` com contorno laranja), link "Pular para o conteúdo", `aria-invalid`/`aria-describedby` nos campos.
- Fonte **Inter** (`next/font`). Gradientes sutis roxo/laranja (`bg-brand-gradient`, `bg-glow`).
- Layout do painel: sidebar fixa em desktop e **drawer** (Dialog do Radix) no mobile; topbar com seletor de loja e menu do usuário; status da API (`GET /health`) no rodapé da sidebar e na Visão geral.

## Cliente de API (`src/lib/api`)

- `client.ts`: `fetch` com base `NEXT_PUBLIC_API_URL` (padrão `http://localhost:8000`), `credentials: 'include'`, `Accept: application/json`, corpo JSON e `Authorization: Bearer` com o token em memória.
- `errors.ts`: toda resposta de erro vira `ApiError { status, code, message, details }` conforme o schema `Error` do contrato. Corpos fora do formato e falhas de rede ganham códigos locais (`internal_error`, `unknown_error`, `network_error`) e mensagem em pt-BR.
- `types.ts`: espelho manual de `docs/api/openapi.yaml`. Contrato mudou → tipos mudam no mesmo PR.
- Um arquivo por recurso (`auth.ts`, `me.ts`, `stores.ts`, `team.ts`, `invitations.ts`, `audit.ts`, `google.ts`, `health.ts`). Componentes não chamam `fetch` direto.

## Fluxo de autenticação

```
Carregar o app ──▶ AuthProvider ──▶ POST /api/auth/refresh (cookie HttpOnly)
                                     ├─ 200 → token em memória → GET /api/me → authenticated
                                     └─ 401 → unauthenticated → RequireAuth manda para /login?redirectTo=…

Chamada com Bearer ──▶ 401 unauthenticated ──▶ refresh (single-flight) ──▶ repete 1 vez
                                                └─ refresh falhou → limpa token → onUnauthenticated → /login
```

- **Access token só em memória** (`tokenStore`). Recarregar a página perde o token; o refresh silencioso restaura a sessão a partir do cookie `vitrineia_refresh` (HttpOnly, `Path=/api/auth`), que o JavaScript nunca lê.
- **Single-flight:** várias chamadas com 401 ao mesmo tempo compartilham um único `POST /api/auth/refresh`. Isso é obrigatório porque o refresh token é rotativo e reuso revoga a família inteira (ADR 0005). Entre abas, quando o navegador suporta, o refresh é serializado com **Web Locks** (`navigator.locks`).
- Só `401` com `code = unauthenticated` dispara refresh; `invalid_credentials` (ex.: senha atual errada) não.
- CSRF: o refresh e o logout são `POST` com `Content-Type: application/json` (exigência do backend).
- `AuthProvider` expõe `status`, `user`, `stores`, `activeStore`, `setActiveStore`, `can(permission)`, `login`, `logout`, `refresh` e `reloadMe`.
- **Loja ativa:** id salvo em `localStorage` (`vitrineia.activeStoreId`); não é segredo. Se a loja salva não estiver mais em `/api/me`, usa a primeira.
- **Permissões:** `can()` lê `permissions` da loja ativa em `/api/me`. Esconder/desabilitar ações é conveniência; o backend é sempre a autoridade.
- **Guarda de rota:** `RequireAuth` no layout do grupo `(dashboard)`, no cliente. Não há middleware de servidor porque o Next não enxerga a sessão (o cookie de refresh tem `Path=/api/auth` e domínio da API).
- `redirectTo` passa por `safeRedirect()`: só caminhos relativos do próprio front (bloqueia `//host` e URLs absolutas).

### Login com Google

1. O botão chama `POST /api/auth/google/url` com `intent: "login"`, `redirectTo` e, se houver, `invitationToken`; o front faz `window.location.assign(url)`.
2. O Google volta para a API (`/api/auth/google/callback`), que define o cookie de refresh (só no login) e redireciona para `/auth/callback?status=…&intent=…&reason=…&redirectTo=…`.
3. Em `/auth/callback`, com `status=success` o front chama `refresh()` (refresh + `/api/me`) e navega para o `redirectTo` guardado (ou `/`). Com `intent=link` não há sessão nova, mas como a página recarregou o token em memória se perdeu: o mesmo refresh + `/api/me` restaura a sessão e traz `googleLinked` atualizado. Com `status=error` mostra uma mensagem por `reason` (`google_denied`, `invalid_state`, `email_not_verified`, `google_account_in_use`, `invitation_email_mismatch`, `provider_error`, `not_found`).
4. Vincular em Configurações › Conta usa `intent: "link"` (exige Bearer); desvincular é `DELETE /api/me/google` (`last_login_method` se for o único método).

A API ecoa o `redirectTo` enviado em `POST /api/auth/google/url`. O front também guarda o mesmo caminho como preferência não sensível (`vitrineia.authRedirect`) antes de sair, usado só como fallback. Os dois passam por `safeRedirect()`.

## Testes

- **Vitest + Testing Library + jsdom**, arquivos em `__tests__/` ao lado do código.
- O setup troca `fetch` por um mock que falha: nenhum teste faz rede real. `src/test/http.ts` tem `mockApi`, `jsonResponse`, `errorResponse`.
- `next/navigation` é mockado globalmente (`src/test/navigation.ts`).
- Cobertura mínima: cliente de API (refresh single-flight, retry único, parsing de erros), AuthProvider/RequireAuth, layout do painel e telas principais.

## Ambiente e build

- `NEXT_PUBLIC_API_URL` é embutida no bundle **em tempo de build** (variável pública do Next). Na imagem `prod`, passe `--build-arg NEXT_PUBLIC_API_URL=…`.
- `next.config.ts` usa `output: "standalone"`; o alvo `prod` do Dockerfile roda `node server.js` como usuário não-root.
- Alvo `dev`: `node:22-alpine` + corepack/pnpm, código montado em `/var/www/app`, `node_modules` em volume nomeado, `pnpm dev --hostname 0.0.0.0 --port 3000`.
- Comandos: `pnpm dev | lint | typecheck | test | build | format` (ou `make app-*` no Docker).
