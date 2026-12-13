# ADR 0009: Site público dentro do app do painel (apps/app)

- **Status:** Aceito (substitui o [ADR 0008](0008-website-institucional.md))
- **Data:** 2026-12-13
- **Spec:** #25

## Contexto
O ADR 0008 criou o website num app próprio (`apps/website`) para ter deploy e cache independentes. Na prática, isso significava um segundo deploy, mais um container, mais um job de CI e tokens de design duplicados, para um site que usa a mesma tecnologia do painel e faz parte do mesmo produto.

## Decisão
O site público fica dentro de `apps/app`, no grupo de rotas `(site)`:

- `/` é a landing; `/termos` e `/privacidade` são as páginas legais; `sitemap.xml` e `robots.txt` ficam na raiz do app.
- A visão geral do painel sai da `/` e vai para `/painel` (`DASHBOARD_HOME` em `src/lib/routes.ts`), que é o destino padrão após login, convite e criação de loja.
- Textos do site em `src/content/site/`, componentes em `src/components/site/`, reaproveitando `Button` e `BrandLogo` do painel.
- O menu do site usa a sessão do `AuthProvider`: quem está logado vê "Ir para o painel".
- `apps/website` foi removido, com o serviço no Docker Compose, os comandos `make website-*`, o job de CI e a `WEBSITE_PORT`.

## Consequências
- Um único deploy e um único front (`http://localhost:3000` em dev).
- Os tokens de design existem em um só lugar.
- Mudar um texto do site gera um deploy do painel inteiro. Aceitamos esse custo.
- As páginas do site continuam pré-renderizadas no build. O `AuthProvider` faz o refresh silencioso também na landing, uma chamada a `/api/auth/refresh` por visita (responde 401 rápido para quem não tem sessão).
- O `robots.txt` bloqueia as rotas do painel e de autenticação.
