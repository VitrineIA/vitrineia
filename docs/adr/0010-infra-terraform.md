# ADR 0010: Infrastructure with Terraform and deployment through GitHub Actions (without Laravel Forge)

- **Status:** Accepted; provider, bootstrap and data superseded by [ADR 0011](0011-vps-hostinger.md) (Hostinger)
- **Date:** 2026-12-13
- **Spec:** #29

## Context
v1 runs on a DigitalOcean droplet set up and deployed by Laravel Forge: the server was configured by hand in the panel and the deployment calls `forge deploy`. None of this is versioned, so there is no way to recreate the environment, review an infrastructure change in a PR or know what is installed. v2 (Symfony + Swoole and Next.js, ADRs 0002, 0004 and 0009) did not yet have a path to production.

## Decision
- **Declarative provisioning with the Terraform CLI**, run from the operator's machine, in `infra/terraform`. Official `digitalocean/digitalocean` provider (the v1 account is already on DigitalOcean). Resources: Ubuntu 24.04 droplet, data volume, reserved IP, cloud firewall, SSH key, project and, optionally, DNS.
- **Bootstrap through cloud-init** (`infra/cloud-init`), with scripts, systemd units and configuration in `infra/host`. Everything runs natively, without Docker in production: PHP 8.4 + Swoole, Node 22, PostgreSQL 17 and Caddy (automatic HTTPS) on the same VPS.
- **Separate code deployment** in `.github/workflows/deploy.yml`: it tests (reuses `ci.yml`), builds both apps on the runner, sends them over SSH to the `deploy` user (sudo only for `vitrineia-deploy`/`vitrineia-rollback`/`vitrineia-status`) and switches releases by symlink, with migrations, health check and automatic rollback. It does not use Terraform.
- **Secrets outside Terraform**: the DigitalOcean token comes from `DIGITALOCEAN_TOKEN`; the app secrets go over SSH to `/etc/vitrineia/*.env` (`make infra-env`). User data and state hold only public keys and configuration.
- **Database on the VPS, data on a volume** with `prevent_destroy`, peer authentication through the socket (no password), daily backup with `pg_dump` sent to an S3-compatible bucket.

## Consequences
- The environment can be recreated from scratch with `terraform apply` + one deployment, and infrastructure changes go through a PR and `terraform plan`.
- A single server: no high availability. Recreating the VPS takes a few minutes of downtime; the data stays on the volume.
- Code rollback does not undo migrations: migrations must be compatible with the previous release (expand/contract). The deployment takes a dump before migrating.
- Changes in `infra/host` do not recreate the VPS (Terraform ignores `user_data` after creation): they are applied with `make infra-sync-host`.
- GitHub's free plan does not offer required reviewers on environments in private repositories. Deployment is gated by the `DEPLOY_ENABLED` variable; with GitHub Team, turn on "Required reviewers" in the `production` environment.
- ADR 0004 planned Vercel for the frontend; with the website and the dashboard on the same VPS, the initial hosting becomes the VPS (Vercel remains possible in the future).
