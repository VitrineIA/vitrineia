terraform {
  required_version = ">= 1.6.0"

  required_providers {
    # Provider oficial, mantido pela Hostinger (github.com/hostinger/terraform-provider-hostinger).
    # 0.1.x ainda é pré-1.0: suba a versão de propósito, lendo o changelog.
    hostinger = {
      source  = "hostinger/hostinger"
      version = "~> 0.1.23"
    }
  }

  # State local por padrão (infra/terraform/terraform.tfstate, fora do Git).
  # Para guardar o state num bucket (recomendado quando houver mais de um operador),
  # veja docs/infra/terraform.md, seção "State".
}

# O token vem da variável de ambiente HOSTINGER_API_TOKEN, nunca de arquivo versionado
# nem de variável Terraform (assim ele não vai para o state nem para o plan).
provider "hostinger" {}
