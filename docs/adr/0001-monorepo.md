# ADR 0001: Monorepo with apps/

- **Status:** Accepted
- **Date:** 2026-12-12

## Context
v2 will have a backend, a web frontend and, in the future, a mobile app. Specs, documentation and agent rules need to see the whole system.

## Decision
A single `VitrineIA/vitrineia` repository with `apps/core` (Symfony), `apps/app` (Next.js), `apps/mobile` (reserved for Expo) and `docs/` at the root. Each app keeps its own package manager and build. The root holds Docker Compose, the Makefile, CI and the agent configuration.

## Consequences
- A change that spans backend and frontend fits in a single PR.
- Coding agents have the full context in one checkout.
- CI needs path filters so it does not run everything on every change.
- The old repositories (`core.vitrineia.app`, `my.vitrineia.app` etc.) remain as legacy.
