#!/usr/bin/env bash
# Reaplica infra/host na VPS sem recriar a máquina (scripts, units, Caddyfile, runtime.env, firewall).
# Use depois de mudar algo em infra/host ou em variáveis como domínio e portas.
#   make infra-sync-host
set -Eeuo pipefail
cd "$(dirname "$0")/.."

host="${VITRINEIA_HOST:-$(terraform -chdir=terraform output -raw server_ip)}"
staging="$(mktemp -d)"
trap 'rm -rf "$staging"' EXIT

terraform -chdir=terraform output -json host_files > "$staging/host_files.json"
terraform -chdir=terraform output -json host_generated_files > "$staging/generated_files.json"
install_script="$staging/install.sh"
echo 'set -Eeuo pipefail' > "$install_script"

index=0
while IFS=$'\t' read -r destination source mode; do
  index=$((index + 1))
  cp "host/$source" "$staging/file-$index"
  echo "install -D -m $mode -o root -g root /tmp/vitrineia-sync/file-$index '$destination'" >> "$install_script"
done < <(jq -r 'to_entries[] | [.key, .value.path, .value.mode] | @tsv' "$staging/host_files.json")

while IFS=$'\t' read -r destination content_base64; do
  index=$((index + 1))
  printf '%s' "$content_base64" | base64 --decode > "$staging/file-$index"
  echo "install -D -m 0644 -o root -g root /tmp/vitrineia-sync/file-$index '$destination'" >> "$install_script"
done < <(jq -r 'to_entries[] | [.key, (.value | @base64)] | @tsv' "$staging/generated_files.json")

cp host/bin/vitrineia-bootstrap "$staging/file-bootstrap"
echo "install -m 0755 /tmp/vitrineia-sync/file-bootstrap /usr/local/sbin/vitrineia-bootstrap" >> "$install_script"
cat >> "$install_script" <<'REMOTE'
chgrp vitrineia /etc/vitrineia/runtime.env && chmod 0640 /etc/vitrineia/runtime.env
visudo -cf /etc/sudoers.d/vitrineia-deploy
install -m 0644 /etc/vitrineia/postgresql-vitrineia.conf /etc/postgresql/17/main/conf.d/vitrineia.conf
systemctl daemon-reload
sshd -t && systemctl reload ssh
/usr/local/sbin/vitrineia-setup-firewall
caddy validate --config /etc/caddy/Caddyfile --adapter caddyfile && systemctl reload caddy
systemctl reload postgresql@17-main
/usr/local/sbin/vitrineia-setup-sites
systemctl restart vitrineia-db-backup.timer
systemctl enable --now vitrineia-integration-reconcile.timer
echo "Arquivos aplicados. Reinicie os apps se mudou runtime.env: sudo systemctl restart vitrineia-core vitrineia-messenger vitrineia-app"
REMOTE

ssh "admin@$host" 'rm -rf /tmp/vitrineia-sync && mkdir -m 0700 /tmp/vitrineia-sync'
scp -q "$staging"/file-* "$install_script" "admin@$host:/tmp/vitrineia-sync/"
ssh "admin@$host" 'sudo bash /tmp/vitrineia-sync/install.sh; rm -rf /tmp/vitrineia-sync'
