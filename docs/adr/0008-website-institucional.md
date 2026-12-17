# ADR 0008: Institutional website in its own app (apps/website)

- **Status:** Superseded by [ADR 0009](0009-site-no-painel.md)
- **Date:** 2026-12-13
- **Spec:** #23

## Context

v1 (`myvitrineia`, Vue) had the landing page inside the same app as the dashboard. v2 needs a public website that presents Activate, Intelligence and Club and leads the merchant to sign up. The dashboard (`apps/app`) is a logged-in application, with an API client, authentication and browser state.

## Decision

Create `apps/website`, a Next.js app separate from the dashboard, with the same stack and the same design system:

- Static pages (prerendered at build time), with no API calls, no login and no browser state.
- Copy and prices concentrated in `src/content/`, separate from the components.
- Actions lead to the dashboard through `NEXT_PUBLIC_APP_URL` (`/cadastro`, `/login`).
- Design tokens copied from `apps/app/src/app/globals.css`. A package shared between the two apps is left for when there are more than two consumers or shared components beyond the tokens.
- pt-BR only at first (the ICP is Brazilian). The English and Spanish versions from v1 were not ported.

## Consequences

- Independent deployment and cache: the website can go to Vercel (or a CDN) without depending on the dashboard, and changing copy does not require deploying the dashboard.
- Better SEO: static HTML, `sitemap.xml`, `robots.txt` and per-page metadata.
- The tokens exist in two files and must be kept in sync (rule in the website's `CLAUDE.md`).
- One more CI job (filtered by path) and one more container in `make go` (port 3002).
- Analytics and marketing cookies do not go in without consent and their own spec (LGPD).
