#!/usr/bin/env bash
# Envia os arquivos de segredo de infra/env para /etc/vitrineia na VPS, por SSH.
# Os segredos não passam pelo Terraform, pelo user data nem pelo Git.
#   make infra-env
set -Eeuo pipefail
cd "$(dirname "$0")/.."

host="${VITRINEIA_HOST:-$(terraform -chdir=terraform output -raw server_ip)}"
sent=0
for name in core app backup; do
  file="env/$name.env"
  [ -f "$file" ] || continue
  if [ "$name" = backup ]; then owner_group="root:root"; mode=0600; else owner_group="root:vitrineia"; mode=0640; fi
  remote_temp="$(ssh "admin@$host" 'mktemp')"
  scp -q "$file" "admin@$host:$remote_temp"
  ssh "admin@$host" "sudo install -m $mode -o ${owner_group%%:*} -g ${owner_group##*:} '$remote_temp' /etc/vitrineia/$name.env && rm -f '$remote_temp'"
  echo "Enviado: /etc/vitrineia/$name.env"
  sent=$((sent + 1))
done
[ "$sent" -gt 0 ] || { echo "Nenhum arquivo em infra/env/*.env. Copie de infra/env/*.env.example." >&2; exit 1; }
echo "Para valer nos apps já no ar: ssh admin@$host 'sudo systemctl restart vitrineia-core vitrineia-messenger vitrineia-app'"
