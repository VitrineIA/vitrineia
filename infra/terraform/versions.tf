terraform {
  required_version = ">= 1.6.0"

  required_providers {
    # Provider oficial, mantido pela DigitalOcean.
    digitalocean = {
      source  = "digitalocean/digitalocean"
      version = "~> 2.0"
    }
  }

  # State local por padrão (infra/terraform/terraform.tfstate, fora do Git).
  # Para guardar o state num bucket (recomendado quando houver mais de um operador),
  # veja docs/infra/terraform.md, seção "State".
}

# O token vem da variável de ambiente DIGITALOCEAN_TOKEN, nunca de arquivo versionado
# nem de variável Terraform (assim ele não vai para o state nem para o plan).
provider "digitalocean" {}
