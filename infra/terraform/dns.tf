# Opcional: só com manage_dns = true e a zona já hospedada na DigitalOcean.
# Com o DNS em outro lugar (Registro.br, Cloudflare), crie os registros A à mão
# apontando para o output reserved_ip.
locals {
  dns_hostnames = var.manage_dns ? toset(concat([var.frontend_domain, var.api_domain], var.frontend_redirect_domains)) : toset([])
}

resource "digitalocean_record" "a" {
  for_each = local.dns_hostnames

  domain = var.dns_zone
  type   = "A"
  name   = each.value == var.dns_zone ? "@" : trimsuffix(each.value, ".${var.dns_zone}")
  value  = digitalocean_reserved_ip.main.ip_address
  ttl    = 300
}
