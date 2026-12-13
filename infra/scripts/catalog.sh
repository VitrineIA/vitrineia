#!/usr/bin/env bash
# Lista, pela API da Hostinger, o que precisa ir no terraform.tfvars:
# data centers, sistemas (templates), planos de VPS com preço e as VPS que já existem.
# Só leitura: não compra nem altera nada.
#   make infra-catalog
set -Eeuo pipefail
: "${HOSTINGER_API_TOKEN:?Defina HOSTINGER_API_TOKEN (hPanel > Perfil > API)}"
api="https://developers.hostinger.com/api"

get() {
  curl -fsS --header "Authorization: Bearer $HOSTINGER_API_TOKEN" --header "Accept: application/json" "$api/$1"
}

echo "== Data centers (data_center_id)"
get vps/v1/data-centers | jq -r '.[] | "\(.id)\t\(.city // "-") (\(.location // "-"), \(.continent // "-"))"'

echo
echo "== Sistemas (template_id). Os scripts deste repo são para Ubuntu 24.04"
get vps/v1/templates | jq -r '.[] | "\(.id)\t\(.name)"' | grep -i ubuntu || true

echo
echo "== Planos de VPS (hostinger_plan), preço em centavos por período"
get 'billing/v1/catalog?category=VPS' | jq -r '.[] | .name as $plan | (.prices // [])[] | "\(.id)\t\($plan)\t\(.price) \(.currency)/\(.period) \(.period_unit)"'

echo
echo "== VPS que já existem nesta conta (para importar: make infra-import VPS_ID=<id>)"
get vps/v1/virtual-machines | jq -r '.[] | "\(.id)\t\(.hostname)\t\(.state)\t\((.ipv4 // [])[0].address // "-")\t\(.plan // "-")\ttemplate: \(.template.name // .template.id // "-")\tdata center: \(.data_center_id // "-")"'
