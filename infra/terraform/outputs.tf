output "reserved_ip" {
  description = "IP fixo da VPS. Aponte os registros A de todos os domínios para ele."
  value       = digitalocean_reserved_ip.main.ip_address
}

output "droplet_id" {
  description = "ID da VPS na DigitalOcean."
  value       = digitalocean_droplet.main.id
}

output "data_volume" {
  description = "Volume com os dados persistentes."
  value       = { name = digitalocean_volume.data.name, id = digitalocean_volume.data.id, size_gb = digitalocean_volume.data.size }
}

output "dns_records_needed" {
  description = "Registros DNS que precisam existir (criados aqui só com manage_dns = true)."
  value       = { for hostname in concat([var.frontend_domain, var.api_domain], var.frontend_redirect_domains) : hostname => "A ${digitalocean_reserved_ip.main.ip_address}" }
}

output "ssh_admin" {
  description = "Acesso de operação (sudo)."
  value       = "ssh admin@${digitalocean_reserved_ip.main.ip_address}"
}

output "github_deploy_variables" {
  description = "Valores para as variables do environment production no GitHub."
  value = {
    DEPLOY_HOST          = digitalocean_reserved_ip.main.ip_address
    DEPLOY_USER          = "deploy"
    NEXT_PUBLIC_SITE_URL = "https://${var.frontend_domain}"
    NEXT_PUBLIC_API_URL  = "https://${var.api_domain}"
    PUBLIC_HEALTH_URL    = "https://${var.api_domain}/health"
  }
}

# Lido por infra/scripts/sync-host.sh para reaplicar a configuração gerada sem recriar a VPS.
output "host_generated_files" {
  description = "Arquivos de configuração gerados (Caddyfile, runtime.env, timer). Sem segredos."
  value       = local.generated_files
}

# Lido por infra/scripts/sync-host.sh: arquivos estáticos de infra/host e onde ficam na VPS.
output "host_files" {
  description = "Destino na VPS => arquivo em infra/host e permissão."
  value       = { for destination, file in local.host_files : destination => { path = file.path, mode = file.mode } }
}
