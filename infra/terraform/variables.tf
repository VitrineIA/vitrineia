# Nada aqui é segredo: IDs do catálogo, chaves públicas, domínios e portas. Segredos
# dos apps ficam em /etc/vitrineia/*.env na VPS (ver docs/infra/terraform.md).
# IDs de plano, data center e sistema: `make infra-catalog`.

variable "project" {
  description = "Prefixo dos nomes dos recursos na Hostinger."
  type        = string
  default     = "vitrineia"

  validation {
    condition     = can(regex("^[a-z][a-z0-9-]{1,30}$", var.project))
    error_message = "Use letras minúsculas, números e hífen."
  }
}

variable "environment" {
  description = "Nome do ambiente (vai nos nomes dos recursos)."
  type        = string
  default     = "production"
}

variable "hostinger_plan" {
  description = "Plano da VPS (id de preço do catálogo, ex.: hostingercom-vps-kvm2-usd-1m = KVM 2 mensal). Só vale para VPS comprada pelo Terraform; numa VPS importada é ignorado."
  type        = string
  default     = "hostingercom-vps-kvm2-usd-1m"
}

variable "data_center_id" {
  description = "Data center da VPS (make infra-catalog). Numa VPS importada, use o dela."
  type        = number

  validation {
    condition     = var.data_center_id >= 1
    error_message = "Use um id de make infra-catalog."
  }
}

variable "template_id" {
  description = "Sistema operacional (make infra-catalog). Os scripts deste repo foram escritos para Ubuntu 24.04. Numa VPS importada, use o dela."
  type        = number

  validation {
    condition     = var.template_id >= 1
    error_message = "Use um id de make infra-catalog."
  }
}

variable "hostname" {
  description = "Hostname (FQDN) da VPS. Vazio: a Hostinger gera um (srvNNNN.hstgr.cloud)."
  type        = string
  default     = null
}

variable "payment_method_id" {
  description = "Método de pagamento da compra. Vazio: o padrão da conta."
  type        = number
  default     = null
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
  description = "Origens liberadas na porta 22 (ufw). O padrão libera tudo porque o runner do GitHub Actions não tem IP fixo; o SSH aceita só chave."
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
  description = "Cria (e substitui) os registros A na DNS da Hostinger. Só ligue se a zona do domínio estiver na Hostinger: é aqui que o domínio passa a apontar para a VPS nova."
  type        = bool
  default     = false
}

variable "dns_zone" {
  description = "Zona DNS na Hostinger (usada só com manage_dns = true)."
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

variable "laravel_sites" {
  description = "Sites Laravel servidos na mesma VPS pelo Caddy + PHP-FPM 8.5, cada um com usuário de sistema, banco PostgreSQL (peer, sem senha) e pool próprios. A chave é o nome curto (usuário, banco e pasta /srv/sites/<nome>)."
  type = map(object({
    domain           = string
    redirect_domains = optional(list(string), [])
    queue_worker     = optional(bool, false)
  }))
  default = {}

  validation {
    condition     = alltrue([for name in keys(var.laravel_sites) : can(regex("^[a-z][a-z0-9]{1,20}$", name)) && !contains(["vitrineia", "postgres", "root", "admin", "deploy", "caddy"], name)])
    error_message = "Use nomes curtos com letras minúsculas e números (viram usuário e banco), diferentes dos usuários do sistema."
  }
}
