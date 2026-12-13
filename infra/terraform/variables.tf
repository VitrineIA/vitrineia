# Nada aqui é segredo: chaves públicas, domínios e tamanhos. Segredos dos apps
# ficam em /etc/vitrineia/*.env na VPS (ver docs/infra/terraform.md).

variable "project" {
  description = "Prefixo dos nomes dos recursos na DigitalOcean."
  type        = string
  default     = "vitrineia"

  validation {
    condition     = can(regex("^[a-z][a-z0-9-]{1,30}$", var.project))
    error_message = "Use letras minúsculas, números e hífen."
  }
}

variable "environment" {
  description = "Nome do ambiente (vai nos nomes e nas tags)."
  type        = string
  default     = "production"
}

variable "region" {
  description = "Região da DigitalOcean (doctl compute region list). nyc3 tem boa latência para o Brasil."
  type        = string
  default     = "nyc3"
}

variable "droplet_size" {
  description = "Tamanho da VPS (doctl compute size list). Trocar o tamanho redimensiona no lugar, com a VPS desligada por alguns minutos."
  type        = string
  default     = "s-2vcpu-4gb"
}

variable "droplet_image" {
  description = "Imagem do sistema. O cloud-init deste repo foi escrito para Ubuntu 24.04. Trocar a imagem recria a VPS."
  type        = string
  default     = "ubuntu-24-04-x64"
}

variable "droplet_backups" {
  description = "Backups semanais do droplet pela DigitalOcean (+20% no preço da VPS). Não cobrem o volume de dados."
  type        = bool
  default     = false
}

variable "monitoring" {
  description = "Agente de métricas da DigitalOcean (gratuito)."
  type        = bool
  default     = true
}

variable "data_volume_size_gb" {
  description = "Tamanho do volume que guarda o PostgreSQL e os backups locais. Só pode crescer."
  type        = number
  default     = 20
}

variable "operator_ssh_public_key_path" {
  description = "Chave pública SSH de quem opera a VPS (usuário admin, com sudo)."
  type        = string
  default     = "~/.ssh/id_ed25519.pub"
}

variable "deploy_ssh_public_key" {
  description = "Chave pública do par usado pelo GitHub Actions (usuário deploy, sem shell livre). A privada vai no secret DEPLOY_SSH_KEY."
  type        = string
}

variable "ssh_allowed_cidrs" {
  description = "Origens liberadas na porta 22. O padrão libera tudo porque o runner do GitHub Actions não tem IP fixo; o SSH aceita só chave."
  type        = list(string)
  default     = ["0.0.0.0/0", "::/0"]
}

variable "frontend_domain" {
  description = "Domínio do site e do painel (Next.js)."
  type        = string
  default     = "vitrineia.app"
}

variable "frontend_redirect_domains" {
  description = "Domínios que redirecionam (301) para o frontend_domain."
  type        = list(string)
  default     = ["www.vitrineia.app"]
}

variable "api_domain" {
  description = "Domínio da API (Symfony + Swoole)."
  type        = string
  default     = "api.vitrineia.app"
}

variable "acme_email" {
  description = "E-mail para avisos do Let's Encrypt (expiração de certificado)."
  type        = string
}

variable "app_port" {
  description = "Porta interna do Next.js (só em 127.0.0.1)."
  type        = number
  default     = 3000
}

variable "core_port" {
  description = "Porta interna da API Swoole (só em 127.0.0.1)."
  type        = number
  default     = 8000
}

variable "swoole_worker_num" {
  description = "Workers do Swoole. Regra prática: 1 a 2 por vCPU."
  type        = number
  default     = 4
}

variable "manage_dns" {
  description = "Cria os registros A/AAAA na DigitalOcean DNS. Só ligue se o DNS do domínio estiver na DigitalOcean."
  type        = bool
  default     = false
}

variable "dns_zone" {
  description = "Zona DNS gerenciada na DigitalOcean (usada só com manage_dns = true)."
  type        = string
  default     = "vitrineia.app"
}

variable "timezone" {
  description = "Fuso da VPS (afeta horário do timer de backup e dos logs)."
  type        = string
  default     = "America/Sao_Paulo"
}

variable "backup_on_calendar" {
  description = "Quando roda o backup do banco (formato OnCalendar do systemd)."
  type        = string
  default     = "*-*-* 03:30:00"
}
