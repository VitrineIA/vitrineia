# ADR 0009: Public website inside the dashboard app (apps/app)

- **Status:** Accepted (supersedes [ADR 0008](0008-website-institucional.md))
- **Date:** 2026-12-13
- **Spec:** #25

## Context
ADR 0008 created the website in its own app (`apps/website`) to have independent deployment and cache. In practice, that meant a second deployment, one more container, one more CI job and duplicated design tokens, for a website that uses the same technology as the dashboard and is part of the same product.

## Decision
The public website lives inside `apps/app`, in the `(site)` route group:

- `/` is the landing page; `/termos` and `/privacidade` are the legal pages; `sitemap.xml` and `robots.txt` are at the app root.
- The dashboard overview moves from `/` to `/painel` (`DASHBOARD_HOME` in `src/lib/routes.ts`), which is the default destination after login, invitation and store creation.
- Website copy in `src/content/site/`, components in `src/components/site/`, reusing `Button` and `BrandLogo` from the dashboard.
- The website menu uses the `AuthProvider` session: logged-in users see "Ir para o painel".
- `apps/website` was removed, along with its Docker Compose service, the `make website-*` commands, the CI job and `WEBSITE_PORT`.

## Consequences
- A single deployment and a single frontend (`http://localhost:3000` in dev).
- The design tokens exist in one place only.
- Changing website copy triggers a deployment of the entire dashboard. We accept that cost.
- The website pages are still prerendered at build time. `AuthProvider` performs the silent refresh on the landing page too, one call to `/api/auth/refresh` per visit (it quickly responds 401 for those without a session).
- `robots.txt` blocks the dashboard and authentication routes.
