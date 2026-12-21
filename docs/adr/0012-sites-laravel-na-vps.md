# ADR 0012: Laravel sites on the same VPS as VitrineIA

- **Status:** Accepted
- **Date:** 2026-12-15
- **Spec:** #33

## Context
The Hostinger VPS (ADR 0011) also serves other Laravel sites that used to be on Forge, outside the VitrineIA product. Forge is being retired, and the same VPS needs to serve them all, with shared PostgreSQL and Redis. The real list of sites lives in `terraform.tfvars`, outside Git.

## Decision
- **One VPS, one Caddy.** VitrineIA stays as in ADR 0010 (Swoole + Next.js). The Laravel sites come in through Terraform's `laravel_sites` variable: each one has a block in the Caddyfile and its own PHP-FPM pool, and can have a queue (`vitrineia-site-queue@<site>`).
- **Two PHP versions side by side**, from the same PPA: 8.4 with Swoole for VitrineIA (version pinned in its `composer.json`) and 8.5-FPM for the Laravel sites (which require `^8.5`). Each service calls the binary of its own version, without depending on the system default `php`.
- **Isolation by user.** Each site has a system user and a PostgreSQL role/database with the same name (peer through the socket, no password), plus its own `.env` and `storage` in `/srv/sites/<site>/shared`.
- **Release-based deployment**, as in VitrineIA. `vitrineia-site-deploy` receives the code (`git archive`), runs composer, the frontend build, migrations and caches, switches the symlink and checks the response; on a 5xx, it goes back to the previous release. `make site-deploy` publishes from a local checkout; the same command works for a CI workflow in each site's repository.

## Consequences
- The processes (Swoole, Next.js, PHP-FPM, PostgreSQL) share 1 vCPU and 4 GB. On-demand PHP-FPM uses no memory without traffic. If it gets tight, upgrade the plan in hPanel.
- A server problem takes down all sites; backups need to cover all databases (`vitrineia-db-backup` dumps VitrineIA's and every site's, issue #59).
- The frontend build of the Laravel sites runs on the VPS (npm). It is simple and good enough while builds are small; if it becomes heavy, it moves to each repository's CI.
