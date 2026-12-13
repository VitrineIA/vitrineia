locals {
  name = "${var.project}-${var.environment}"
  tags = [var.project, var.environment]

  # Nome do volume vira o id do disco na VPS: /dev/disk/by-id/scsi-0DO_Volume_<nome>.
  data_volume_name = "${local.name}-data"

  # Arquivos copiados para a VPS pelo cloud-init. Ficam em infra/host para que
  # possam ser lidos, testados e reaplicados (make infra-sync-host) sem recriar a VPS.
  host_files = {
    "/usr/local/sbin/vitrineia-deploy"                      = { path = "bin/vitrineia-deploy", mode = "0755" }
    "/usr/local/sbin/vitrineia-rollback"                    = { path = "bin/vitrineia-rollback", mode = "0755" }
    "/usr/local/sbin/vitrineia-db-backup"                   = { path = "bin/vitrineia-db-backup", mode = "0755" }
    "/usr/local/sbin/vitrineia-db-restore"                  = { path = "bin/vitrineia-db-restore", mode = "0755" }
    "/usr/local/sbin/vitrineia-setup-postgres"              = { path = "bin/vitrineia-setup-postgres", mode = "0755" }
    "/usr/local/sbin/vitrineia-status"                      = { path = "bin/vitrineia-status", mode = "0755" }
    "/etc/systemd/system/vitrineia-core.service"            = { path = "systemd/vitrineia-core.service", mode = "0644" }
    "/etc/systemd/system/vitrineia-app.service"             = { path = "systemd/vitrineia-app.service", mode = "0644" }
    "/etc/systemd/system/vitrineia-messenger.service"       = { path = "systemd/vitrineia-messenger.service", mode = "0644" }
    "/etc/systemd/system/vitrineia-db-backup.service"       = { path = "systemd/vitrineia-db-backup.service", mode = "0644" }
    "/etc/sudoers.d/vitrineia-deploy"                       = { path = "sudoers/vitrineia-deploy", mode = "0440" }
    "/etc/php/8.4/cli/conf.d/99-vitrineia.ini"              = { path = "config/99-vitrineia.ini", mode = "0644" }
    "/etc/ssh/sshd_config.d/10-vitrineia.conf"              = { path = "config/sshd-vitrineia.conf", mode = "0644" }
    "/etc/postgresql-common/createcluster.d/vitrineia.conf" = { path = "config/createcluster-vitrineia.conf", mode = "0644" }
    "/etc/vitrineia/postgresql-vitrineia.conf"              = { path = "config/postgresql-vitrineia.conf", mode = "0644" }
  }

  # Configuração gerada a partir das variáveis (sem segredos).
  generated_files = {
    "/etc/caddy/Caddyfile" = templatefile("${path.module}/../host/caddy/Caddyfile.tftpl", {
      acme_email                = var.acme_email
      frontend_domain           = var.frontend_domain
      frontend_redirect_domains = var.frontend_redirect_domains
      api_domain                = var.api_domain
      app_port                  = var.app_port
      core_port                 = var.core_port
    })
    "/etc/vitrineia/runtime.env" = templatefile("${path.module}/../host/runtime.env.tftpl", {
      frontend_domain   = var.frontend_domain
      api_domain        = var.api_domain
      app_port          = var.app_port
      core_port         = var.core_port
      swoole_worker_num = var.swoole_worker_num
      data_volume_name  = local.data_volume_name
    })
    "/etc/systemd/system/vitrineia-db-backup.timer" = templatefile("${path.module}/../host/systemd/vitrineia-db-backup.timer.tftpl", {
      backup_on_calendar = var.backup_on_calendar
    })
  }

  user_data = templatefile("${path.module}/../cloud-init/cloud-init.yaml.tftpl", {
    timezone             = var.timezone
    operator_ssh_key     = trimspace(file(pathexpand(var.operator_ssh_public_key_path)))
    deploy_ssh_key       = trimspace(var.deploy_ssh_public_key)
    data_volume_name     = local.data_volume_name
    ssh_allowed_cidrs    = var.ssh_allowed_cidrs
    bootstrap_script_b64 = filebase64("${path.module}/../host/bin/vitrineia-bootstrap")
    host_files           = { for destination, file in local.host_files : destination => { mode = file.mode, content = filebase64("${path.module}/../host/${file.path}") } }
    generated_files      = { for destination, content in local.generated_files : destination => base64encode(content) }
  })
}

resource "digitalocean_project" "main" {
  name        = local.name
  description = "VitrineIA v2 (${var.environment}). Gerenciado por Terraform em infra/terraform."
  purpose     = "Web Application"
  environment = var.environment == "production" ? "Production" : "Staging"
  resources = [
    digitalocean_droplet.main.urn,
    digitalocean_volume.data.urn,
    digitalocean_reserved_ip.main.urn,
  ]
}

resource "digitalocean_ssh_key" "operator" {
  name       = "${local.name}-operator"
  public_key = trimspace(file(pathexpand(var.operator_ssh_public_key_path)))
}

# Dados persistentes (PostgreSQL e backups locais). Vive fora da VPS: recriar a VPS
# não apaga o volume, e o cloud-init da VPS nova reaproveita o banco que estiver nele.
resource "digitalocean_volume" "data" {
  name                     = local.data_volume_name
  region                   = var.region
  size                     = var.data_volume_size_gb
  initial_filesystem_type  = "ext4"
  initial_filesystem_label = "vitrineia-data"
  description              = "PostgreSQL e backups locais da VitrineIA (${var.environment})"
  tags                     = local.tags

  lifecycle {
    prevent_destroy = true
  }
}

resource "digitalocean_droplet" "main" {
  name       = local.name
  region     = var.region
  size       = var.droplet_size
  image      = var.droplet_image
  backups    = var.droplet_backups
  monitoring = var.monitoring
  ipv6       = true
  ssh_keys   = [digitalocean_ssh_key.operator.fingerprint]
  volume_ids = [digitalocean_volume.data.id]
  user_data  = local.user_data
  tags       = local.tags

  # Redimensionar só a CPU/RAM mantém o disco e permite voltar ao tamanho anterior.
  resize_disk       = false
  graceful_shutdown = true

  lifecycle {
    # O user data só roda no primeiro boot. Mudar um script em infra/host não deve
    # recriar a VPS: reaplique com `make infra-sync-host`. Para recriar de propósito:
    # terraform apply -replace=digitalocean_droplet.main
    ignore_changes = [user_data, ssh_keys]
  }
}

# IP fixo: o DNS continua válido mesmo se a VPS for recriada.
resource "digitalocean_reserved_ip" "main" {
  region = var.region
}

resource "digitalocean_reserved_ip_assignment" "main" {
  ip_address = digitalocean_reserved_ip.main.ip_address
  droplet_id = digitalocean_droplet.main.id
}
