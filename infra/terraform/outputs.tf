output "server_ip" {
  description = "IPv4 da VPS (fixo enquanto a VPS existir). Aponte os registros A de todos os domínios para ele."
  value       = hostinger_vps.main.ipv4_address
}

output "server_ipv6" {
  description = "IPv6 da VPS, se houver (registros AAAA são opcionais)."
  value       = hostinger_vps.main.ipv6_address
}

output "vps_id" {
  description = "ID da VPS na Hostinger."
  value       = hostinger_vps.main.vps_id
}

output "dns_records_needed" {
  description = "Registros DNS que precisam existir (criados aqui só com manage_dns = true)."
  value       = { for hostname in concat([var.frontend_domain, var.api_domain], var.frontend_redirect_domains, flatten([for site in values(var.laravel_sites) : concat([site.domain], site.redirect_domains)])) : hostname => "A ${hostinger_vps.main.ipv4_address}" }
}

output "ssh_admin" {
  description = "Acesso de operação (sudo)."
  value       = "ssh admin@${hostinger_vps.main.ipv4_address}"
}

output "github_deploy_variables" {
  description = "Valores para as variables do environment production no GitHub."
  value = {
    DEPLOY_HOST          = hostinger_vps.main.ipv4_address
    DEPLOY_USER          = "deploy"
    NEXT_PUBLIC_SITE_URL = "https://${var.frontend_domain}"
    NEXT_PUBLIC_API_URL  = "https://${var.api_domain}"
    PUBLIC_HEALTH_URL    = "https://${var.api_domain}/health"
  }
}

# Lido por infra/scripts/sync-host.sh para reaplicar a configuração gerada sem recriar a VPS.
output "host_generated_files" {
  description = "Arquivos de configuração gerados (Caddyfile, runtime.env, timer). Sem segredos."
  value       = merge(local.generated_files, local.site_pool_files)
}

# Lido por infra/scripts/sync-host.sh: arquivos estáticos de infra/host e onde ficam na VPS.
output "host_files" {
  description = "Destino na VPS => arquivo em infra/host e permissão."
  value       = { for destination, file in local.host_files : destination => { path = file.path, mode = file.mode } }
}

# Lido por infra/scripts/bootstrap.sh (VPS importada). Não tem segredo; está marcado
# como sensitive só para não despejar 40 KB de script em todo `terraform output`.
output "post_install_script" {
  description = "Script de preparação da VPS (o mesmo enviado à Hostinger)."
  value       = local.post_install_script
  sensitive   = true
}
