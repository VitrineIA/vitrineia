#!/usr/bin/env bash
# Publica um site Laravel (laravel_sites) a partir de um checkout local: empacota o
# origin/<branch> com git archive, envia por SSH e roda vitrineia-site-deploy na VPS.
#   make site-deploy SITE=devafora REPO=~/Workspace/devafora [BRANCH=main]
# Sem state do Terraform na máquina, informe o IP: VITRINEIA_HOST=1.2.3.4
set -Eeuo pipefail
cd "$(dirname "$0")/.."

site="${1:?Uso: site-deploy.sh <site> <checkout> [branch]}"
repository="${2:?Uso: site-deploy.sh <site> <checkout> [branch]}"
branch="${3:-main}"
host="${VITRINEIA_HOST:-$(terraform -chdir=terraform output -raw server_ip)}"

git -C "$repository" fetch --quiet origin "$branch"
sha="$(git -C "$repository" rev-parse --short=12 "origin/$branch")"
release_id="$(date -u +%Y%m%dT%H%M%SZ)-$sha"
archive="$(mktemp)"
trap 'rm -f "$archive"' EXIT
git -C "$repository" archive --format=tar.gz "origin/$branch" > "$archive"

echo "Publicando $site ($branch @ $sha) em $host como $release_id"
remote_temp="$(ssh "admin@$host" mktemp)"
scp -q "$archive" "admin@$host:$remote_temp"
ssh "admin@$host" "sudo install -D -m 0640 -o deploy -g deploy '$remote_temp' '/home/deploy/incoming/site-$site-$release_id.tar.gz' && rm -f '$remote_temp' && sudo vitrineia-site-deploy '$site' '$release_id'"
