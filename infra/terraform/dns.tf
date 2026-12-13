# Opcional: só com manage_dns = true e a zona hospedada na DNS da Hostinger.
# Com o DNS em outro lugar (Registro.br, Cloudflare), crie os registros A à mão
# apontando para o output server_ip.
# overwrite = true substitui o A que já existir com o mesmo nome: é a virada do domínio.
locals {
  dns_hostnames = var.manage_dns ? toset(concat([var.frontend_domain, var.api_domain], var.frontend_redirect_domains)) : toset([])
}

resource "hostinger_dns_record" "a" {
  for_each = local.dns_hostnames

  zone      = var.dns_zone
  name      = each.value == var.dns_zone ? "@" : trimsuffix(each.value, ".${var.dns_zone}")
  type      = "A"
  value     = hostinger_vps.main.ipv4_address
  ttl       = 300
  overwrite = true
}
