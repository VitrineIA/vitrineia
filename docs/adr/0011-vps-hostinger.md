# ADR 0011: Hostinger VPS instead of DigitalOcean

- **Status:** Accepted
- **Date:** 2026-12-13
- **Spec:** #31
- **Partially supersedes:** [ADR 0010](0010-infra-terraform.md) (provider, bootstrap and data; the rest still applies)

## Context
ADR 0010 chose DigitalOcean because v1 runs there, leaving the provider as a decision to validate. v2 production will run on a Hostinger VPS. Nothing had been applied, so the switch does not migrate any resources.

Hostinger has an official Terraform provider (`hostinger/hostinger`, 0.1.x), with fewer resources than DigitalOcean's: VPS, SSH key, post-install script and DNS. There is no block volume or reserved IP, the VPS does not accept user data (cloud-init) and the managed firewall has not yet shipped in a published provider version.

## Decision
- **Provider `hostinger/hostinger` ~> 0.1.23**, token in `HOSTINGER_API_TOKEN`. `hostinger_vps` buys a new VPS **or** adopts an existing one through `terraform import` (no purchase).
- **Post-install script instead of cloud-init**: Terraform generates a bash script (`infra/host/post-install.sh.tftpl`) with the `infra/host` files compressed, below the API's 48 KB limit. Hostinger runs the script as root after installing the system; on an imported VPS, the same script runs over SSH (`make infra-bootstrap`).
- **VPS protected from Terraform itself**: `prevent_destroy` (destroying cancels the subscription and wipes the disk) and `ignore_changes` on plan, data center, system and script (changing them would buy another VPS or reinstall the system).
- **Firewall only in ufw** inside the VPS until the provider publishes `hostinger_vps_firewall`. Update: [ADR 0013](0013-origem-so-pelo-cloudflare.md) restricts 80/443 to Cloudflare's ranges.
- **Database on the VPS disk.** Without a separate volume, data protection is the daily off-VPS backup (rclone to an S3-compatible bucket outside Hostinger), plus Hostinger's own backups.
- Systemd, Caddy, deployment through GitHub Actions, rollback and secrets remain as in ADR 0010.

## Consequences
- Reinstalling or replacing the VPS wipes the database: recovery now means restoring the latest external backup. Testing the restore is no longer optional.
- The IP only changes if the VPS is replaced; in that case DNS must be updated (manually or with `manage_dns`).
- The provider is pre-1.0: version upgrades are done deliberately, reading the changelog, and checked with `terraform plan`.
- When the provider publishes the managed firewall, it goes in as a second layer (ufw stays).
