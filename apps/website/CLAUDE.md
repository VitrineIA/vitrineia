# apps/website: regras locais para agentes

Website institucional da VitrineIA (landing, termos, privacidade) em **Next.js 16 (App Router) + React 19 + TypeScript estrito + Tailwind CSS v4**, gerenciado com **pnpm**. Spec: #23. Decisão: ADR 0008. Leia também o `CLAUDE.md` da raiz.

> Next.js 16 tem mudanças em relação ao que você conhece. Na dúvida, consulte `node_modules/next/dist/docs/` antes de usar uma API.

## O que é e o que não é

- Site **público e estático**: todas as páginas são pré-renderizadas no build. Não chama a API, não tem login, não guarda nada no navegador.
- Toda ação leva ao painel (`apps/app`) por `links.register` e `links.login` (`src/lib/links.ts`, a partir de `NEXT_PUBLIC_APP_URL`).
- Analytics, pixels e cookies de marketing exigem consentimento (LGPD) e uma spec própria. Não adicione sem ela.

## Estrutura

```
src/
├── app/                  # layout (menu e rodapé), page.tsx (landing), termos/, privacidade/, sitemap.ts, robots.ts
├── components/
│   ├── layout/           # SiteHeader (único Client Component: menu mobile), SiteFooter, Logo
│   ├── sections/         # uma seção da landing por arquivo (Hero, Products, Pricing...)
│   ├── legal/            # LegalPage: renderiza um LegalDocument
│   └── ui/               # ButtonLink, Container, SectionHeading
├── content/              # TODO o texto do site: landing.ts, products.ts, pricing.ts, legal.ts
└── lib/                  # links.ts (URLs do painel e do site), class-names.ts
```

## Regras

1. **Texto mora em `src/content/`**, não nos componentes. Mudou um preço? Só `pricing.ts`. Novo item de menu? `navigation` em `landing.ts`, com a seção de mesmo `id` na página (um teste verifica).
2. **Sem promessa de resultado.** Nada de "aumente suas vendas em X%", estatística inventada ou "receita incremental" para receita atribuída. Exemplos com números são marcados como ilustrativos. O teste `content/__tests__/copy-rules.test.ts` barra as frases da v1.
3. **Preços** seguem o documento de produto e são de lançamento. Não publique o pacote completo enquanto ele não tiver preço.
4. **Páginas legais** (`legal.ts`) precisam de revisão jurídica antes de mudanças relevantes. Atualize `lastUpdated` quando mudar o texto.
5. **Design system** igual ao do painel: tokens em `src/app/globals.css` (copiados de `apps/app`; mudou lá, mude aqui). Cores só por token, texto sobre laranja com `text-primary-foreground`, foco visível sempre.
6. **Acessibilidade:** um `h1` por página, cada seção com `aria-labelledby`, ícones decorativos com `aria-hidden`, nada só por cor.
7. **SEO:** cada página exporta `metadata` com `title`, `description` e `alternates.canonical`. Página nova entra em `sitemap.ts`.
8. Server Components por padrão. `"use client"` só quando houver estado no navegador (hoje, só o menu mobile).

## Comandos

```bash
pnpm dev          # http://localhost:3002
pnpm lint         # ESLint (inclui a regra de nomes por extenso)
pnpm typecheck    # tsc --noEmit
pnpm test         # Vitest + Testing Library
pnpm build        # build de produção (output standalone)
pnpm format       # Prettier
```

No Docker: `make website-lint`, `make website-typecheck`, `make website-test`, `make website-build`. O `make go` sobe o site em `http://localhost:3002` (`WEBSITE_PORT`).
