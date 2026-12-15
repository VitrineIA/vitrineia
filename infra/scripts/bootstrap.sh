#!/usr/bin/env bash
# Prepara uma VPS importada (que não passou pelo post-install script da Hostinger):
# envia o mesmo script gerado pelo Terraform e roda como root, por SSH.
# Depois dele, o root não entra mais por SSH: use admin (make infra-ssh).
#   make infra-bootstrap
set -Eeuo pipefail
cd "$(dirname "$0")/.."

host="${VITRINEIA_HOST:-$(terraform -chdir=terraform output -raw server_ip)}"
user="${BOOTSTRAP_USER:-root}"
script="$(mktemp)"
trap 'rm -f "$script"' EXIT
terraform -chdir=terraform output -raw post_install_script > "$script"

echo "Rodando o bootstrap em $user@$host (leva uns 10 minutos)"
remote_command='cat > /root/vitrineia-post-install.sh && bash /root/vitrineia-post-install.sh; status=$?; rm -f /root/vitrineia-post-install.sh; exit $status'
if [ "$user" = root ]; then
  ssh "root@$host" "$remote_command" < "$script"
else
  ssh "$user@$host" "sudo bash -c '$remote_command'" < "$script"
fi
echo "Pronto. Acesso a partir de agora: ssh admin@$host"
