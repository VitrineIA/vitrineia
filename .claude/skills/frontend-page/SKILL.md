---
name: frontend-page
description: Create a page or flow in the Next.js dashboard (apps/app) following the VitrineIA design system, the typed API client and the permission rules. Use for any new dashboard screen.
---

# New dashboard page

1. Route in `apps/app/src/app/(dashboard)/<route>/page.tsx` (logged-in area) or `src/app/(auth)/...` (public). Use the existing layouts; never recreate the sidebar/topbar.
2. Data: functions in `src/lib/api/<resource>.ts` using the `apiClient` (handles Bearer, silent refresh and errors in the API format). Types in `src/lib/api/types.ts`, aligned with `docs/api/openapi.yaml`.
3. UI: components from `src/components/ui` (Button, Input, Card, Badge, Dialog, Table...). Colors only through tokens (`bg-surface`, `text-muted`, `bg-primary`...). Dark-first.
4. Required states: loading, empty, error, success and **no permission** (use `usePermissions().can('perm')`).
5. Forms: client-side validation with zod + display of the `error.details` returned by the API.
6. Full names, no abbreviations or single letters (`response`, `event`, `member`, `index`): the "Naming" rule in the root `CLAUDE.md`, enforced by ESLint.
7. Copy in Brazilian Portuguese, direct tone, with no promises of financial results.
8. Component test with Testing Library in `__tests__` next to the page.
9. `pnpm lint && pnpm typecheck && pnpm test && pnpm build` in `apps/app`.
