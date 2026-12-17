# ADR 0004: Web frontend in Next.js with React

- **Status:** Accepted
- **Date:** 2026-12-12
- **Confirms:** the Next.js decision recorded in Notion on 2026-12-10

## Context
The frontend includes the merchant dashboard and, later, public portals (e.g. Club at `<store>.club.vitrineia.app`) that benefit from SSR.

## Decision
`apps/app` in Next.js (React, TypeScript), consuming the `apps/core` API. Initially hosted on Vercel; cost-effective alternatives (Node on the VPS, Coolify or Cloudflare with OpenNext) follow the recommendation in the product document. Update: [ADR 0010](0010-infra-terraform.md) moves the frontend to the same VPS as the API.

## Consequences
- The future mobile app (Expo/React Native) shares the language and the React ecosystem with the web: hooks, API client and types can become shared packages in the monorepo, if it makes sense.
- Typed API contracts (e.g. types generated from OpenAPI) serve web and mobile.
- Design system with the tokens of the current landing page (dark-first, purple and orange).
