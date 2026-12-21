locals {
  name = "${var.project}-${var.environment}"

  operator_ssh_key = trimspace(file(pathexpand(var.operator_ssh_public_key_path)))

  # Arquivos copiados para a VPS pelo post-install script. Ficam em infra/host para que
  # possam ser lidos, testados e reaplicados (make infra-sync-host) sem recriar a VPS.
  host_files = {
    "/usr/local/sbin/vitrineia-deploy"                            = { path = "bin/vitrineia-deploy", mode = "0755" }
    "/usr/local/sbin/vitrineia-rollback"                          = { path = "bin/vitrineia-rollback", mode = "0755" }
    "/usr/local/sbin/vitrineia-db-backup"                         = { path = "bin/vitrineia-db-backup", mode = "0755" }
    "/usr/local/sbin/vitrineia-db-restore"                        = { path = "bin/vitrineia-db-restore", mode = "0755" }
    "/usr/local/sbin/vitrineia-setup-postgres"                    = { path = "bin/vitrineia-setup-postgres", mode = "0755" }
    "/usr/local/sbin/vitrineia-status"                            = { path = "bin/vitrineia-status", mode = "0755" }
    "/usr/local/sbin/vitrineia-setup-sites"                       = { path = "bin/vitrineia-setup-sites", mode = "0755" }
    "/usr/local/sbin/vitrineia-site-deploy"                       = { path = "bin/vitrineia-site-deploy", mode = "0755" }
    "/usr/local/sbin/vitrineia-setup-firewall"                    = { path = "bin/vitrineia-setup-firewall", mode = "0755" }
    "/etc/systemd/system/vitrineia-site-queue@.service"           = { path = "systemd/vitrineia-site-queue@.service", mode = "0644" }
    "/etc/systemd/system/vitrineia-core.service"                  = { path = "systemd/vitrineia-core.service", mode = "0644" }
    "/etc/systemd/system/vitrineia-app.service"                   = { path = "systemd/vitrineia-app.service", mode = "0644" }
    "/etc/systemd/system/vitrineia-messenger.service"             = { path = "systemd/vitrineia-messenger.service", mode = "0644" }
    "/etc/systemd/system/vitrineia-db-backup.service"             = { path = "systemd/vitrineia-db-backup.service", mode = "0644" }
    "/etc/systemd/system/vitrineia-integration-reconcile.service" = { path = "systemd/vitrineia-integration-reconcile.service", mode = "0644" }
    "/etc/systemd/system/vitrineia-integration-reconcile.timer"   = { path = "systemd/vitrineia-integration-reconcile.timer", mode = "0644" }
    "/etc/sudoers.d/vitrineia-deploy"                             = { path = "sudoers/vitrineia-deploy", mode = "0440" }
    "/etc/php/8.4/cli/conf.d/99-vitrineia.ini"                    = { path = "config/99-vitrineia.ini", mode = "0644" }
    "/etc/ssh/sshd_config.d/10-vitrineia.conf"                    = { path = "config/sshd-vitrineia.conf", mode = "0644" }
    "/etc/postgresql-common/createcluster.d/vitrineia.conf"       = { path = "config/createcluster-vitrineia.conf", mode = "0644" }
    "/etc/vitrineia/postgresql-vitrineia.conf"                    = { path = "config/postgresql-vitrineia.conf", mode = "0644" }
  }

  # Faixas em que o Caddy confia como proxy (para ler o IP do visitante em CF-Connecting-IP).
  # Com a origem aberta para a internet inteira, não confia em ninguém: o cabeçalho seria forjável.
  trusted_proxies = [for cidr in var.http_allowed_cidrs : cidr if !contains(["0.0.0.0/0", "::/0"], cidr)]

  # Configuração gerada a partir das variáveis (sem segredos).
  generated_files = {
    "/etc/caddy/Caddyfile" = templatefile("${path.module}/../host/caddy/Caddyfile.tftpl", {
      acme_email                = var.acme_email
      frontend_domain           = var.frontend_domain
      frontend_redirect_domains = var.frontend_redirect_domains
      api_domain                = var.api_domain
      app_port                  = var.app_port
      core_port                 = var.core_port
      laravel_sites             = var.laravel_sites
      trusted_proxies           = local.trusted_proxies
    })
    "/etc/vitrineia/runtime.env" = templatefile("${path.module}/../host/runtime.env.tftpl", {
      frontend_domain   = var.frontend_domain
      api_domain        = var.api_domain
      app_port          = var.app_port
      core_port         = var.core_port
      swoole_worker_num = var.swoole_worker_num
    })
    "/etc/vitrineia/firewall.env" = "SSH_ALLOWED_CIDRS=\"${join(" ", var.ssh_allowed_cidrs)}\"\nHTTP_ALLOWED_CIDRS=\"${join(" ", var.http_allowed_cidrs)}\"\n"
    "/etc/vitrineia/sites.list"   = join("", [for name, site in var.laravel_sites : "${name} ${site.domain} ${site.queue_worker ? "queue" : "-"}\n"])
    "/etc/systemd/system/vitrineia-db-backup.timer" = templatefile("${path.module}/../host/systemd/vitrineia-db-backup.timer.tftpl", {
      backup_on_calendar = var.backup_on_calendar
    })
  }

  # Um pool PHP-FPM por site Laravel. Ficam em /etc/vitrineia/php-fpm e só vão para o
  # pool.d depois que o usuário do site existe (vitrineia-setup-sites).
  site_pool_files = { for name, site in var.laravel_sites : "/etc/vitrineia/php-fpm/site-${name}.conf" => templatefile("${path.module}/../host/php/site-pool.conf.tftpl", { name = name }) }

  # Script que prepara a VPS (o equivalente ao cloud-init, que a Hostinger não recebe).
  # Roda como root logo depois da instalação do sistema numa VPS comprada pelo Terraform;
  # numa VPS importada, roda por SSH com `make infra-bootstrap`. Sem segredos.
  # Os arquivos vão comprimidos: a API da Hostinger limita o script a 48 KB.
  post_install_script = templatefile("${path.module}/../host/post-install.sh.tftpl", {
    timezone         = var.timezone
    operator_ssh_key = base64gzip(local.operator_ssh_key)
    deploy_ssh_key   = base64gzip(trimspace(var.deploy_ssh_public_key))
    bootstrap_script = base64gzip(file("${path.module}/../host/bin/vitrineia-bootstrap"))
    host_files       = { for destination, file in local.host_files : destination => { mode = file.mode, content = base64gzip(file("${path.module}/../host/${file.path}")) } }
    generated_files  = { for destination, content in merge(local.generated_files, local.site_pool_files) : destination => base64gzip(content) }
  })
}

# Chave de quem opera (vira a chave do root na VPS comprada; o bootstrap cria o
# usuário admin com ela e desliga o login de root por SSH).
resource "hostinger_vps_ssh_key" "operator" {
  name = "${local.name}-operator"
  key  = local.operator_ssh_key
}

resource "hostinger_vps_post_install_script" "bootstrap" {
  name    = "${local.name}-bootstrap"
  content = local.post_install_script
}

# Criar este recurso COMPRA uma VPS (assinatura cobrada no método de pagamento da conta).
# Para usar uma VPS que já existe, importe antes do primeiro apply:
#   make infra-import VPS_ID=123456   (ids em make infra-catalog)
# O PostgreSQL fica no disco desta VPS: a proteção dos dados é o backup externo
# diário (vitrineia-db-backup) somado aos backups da própria Hostinger.
resource "hostinger_vps" "main" {
  plan                   = var.hostinger_plan
  data_center_id         = var.data_center_id
  template_id            = var.template_id
  hostname               = var.hostname
  payment_method_id      = var.payment_method_id
  post_install_script_id = tonumber(hostinger_vps_post_install_script.bootstrap.id)
  ssh_key_ids            = [tonumber(hostinger_vps_ssh_key.operator.id)]

  lifecycle {
    # O destroy cancela a assinatura e apaga o disco (com o banco). Para encerrar a
    # VPS de propósito, veja "Destroy" em docs/infra/terraform.md.
    prevent_destroy = true

    # Mudar qualquer um destes reinstalaria o sistema (template_id) ou compraria outra
    # VPS (plan, data_center_id): perda do banco. Nada disso acontece por um apply.
    # Mudanças em infra/host vão com `make infra-sync-host`; reinstalar é pelo hPanel.
    ignore_changes = [plan, data_center_id, template_id, password, payment_method_id, post_install_script_id, ssh_key_ids]
  }
}
