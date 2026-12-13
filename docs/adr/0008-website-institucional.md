# ADR 0008: Website institucional em app próprio (apps/website)

- **Status:** Substituído pelo [ADR 0009](0009-site-no-painel.md)
- **Data:** 2026-12-13
- **Spec:** #23

## Contexto

A v1 (`myvitrineia`, Vue) tinha a landing page dentro do mesmo app do painel. A v2 precisa de um site público que apresente Activate, Intelligence e Club e leve o lojista ao cadastro. O painel (`apps/app`) é uma aplicação logada, com cliente de API, autenticação e estado no navegador.

## Decisão

Criar `apps/website`, um app Next.js separado do painel, com o mesmo stack e o mesmo design system:

- Páginas estáticas (pré-renderizadas no build), sem chamada à API, sem login e sem estado no navegador.
- Textos e preços concentrados em `src/content/`, separados dos componentes.
- Ações levam ao painel por `NEXT_PUBLIC_APP_URL` (`/cadastro`, `/login`).
- Tokens de design copiados de `apps/app/src/app/globals.css`. Um pacote compartilhado entre os dois apps fica para quando houver mais de dois consumidores ou componentes em comum além dos tokens.
- pt-BR apenas no início (o ICP é brasileiro). Inglês e espanhol da v1 não foram portados.

## Consequências

- Deploy e cache independentes: o site pode ir para a Vercel (ou CDN) sem depender do painel, e mudar texto não exige deploy do painel.
- SEO melhor: HTML estático, `sitemap.xml`, `robots.txt` e metadados por página.
- Os tokens existem em dois arquivos e precisam ser mantidos juntos (regra no `CLAUDE.md` do website).
- Mais um job na CI (filtrado por caminho) e mais um container no `make go` (porta 3002).
- Analytics e cookies de marketing não entram sem consentimento e spec própria (LGPD).
