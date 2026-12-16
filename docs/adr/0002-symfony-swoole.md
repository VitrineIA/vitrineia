# ADR 0002: Symfony running on Swoole

- **Status:** Accepted
- **Date:** 2026-12-12
- **Supersedes:** the FrankenPHP Worker Mode decision recorded in Notion on 2026-12-10

## Context
We want the Symfony ecosystem (Security, Messenger, Doctrine) with the performance of a persistent-process runtime, hosted on a VPS.

## Decision
Backend in **Symfony 7.4 LTS** (supported until 2029) with PHP 8.4, served by Swoole through the Symfony Runtime component (Swoole runtime package to be chosen during setup, e.g. `runtime/swoole`), in a Docker container.

## Consequences
- The kernel stays in memory between requests: lower latency, but a risk of leaking state (user, tenant, EntityManager). Requires discipline with `ResetInterface` and isolation tests.
- The Swoole/OpenSwoole extension must be in the image; library compatibility with coroutines must be checked (initially, no coroutines in domain code).
- Messenger workers remain separate processes.
- The choice between Swoole and OpenSwoole and the runtime package version are left to the backend bootstrap spec.
