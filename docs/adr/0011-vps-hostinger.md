# ADR 0011: VPS na Hostinger no lugar da DigitalOcean

- **Status:** Aceito
- **Data:** 2026-12-13
- **Spec:** #31
- **Substitui em parte:** [ADR 0010](0010-infra-terraform.md) (provedor, bootstrap e dados; o resto continua valendo)

## Contexto
O ADR 0010 escolheu a DigitalOcean porque a v1 roda lá, deixando o provedor como decisão a validar. A produção da v2 vai rodar numa VPS da Hostinger. Nada tinha sido aplicado, então a troca não migra recursos.

A Hostinger tem um provider Terraform oficial (`hostinger/hostinger`, 0.1.x), com menos recursos que o da DigitalOcean: VPS, chave SSH, post-install script e DNS. Não há volume em bloco nem IP reservado, a VPS não recebe user data (cloud-init) e o firewall gerenciado ainda não saiu numa versão publicada do provider.

## Decisão
- **Provider `hostinger/hostinger` ~> 0.1.23**, token em `HOSTINGER_API_TOKEN`. O `hostinger_vps` compra uma VPS nova **ou** adota uma existente por `terraform import` (sem compra).
- **Post-install script no lugar do cloud-init**: o Terraform gera um script bash (`infra/host/post-install.sh.tftpl`) com os arquivos de `infra/host` comprimidos, abaixo do limite de 48 KB da API. A Hostinger roda o script como root depois de instalar o sistema; numa VPS importada, o mesmo script roda por SSH (`make infra-bootstrap`).
- **VPS protegida contra o próprio Terraform**: `prevent_destroy` (o destroy cancela a assinatura e apaga o disco) e `ignore_changes` em plano, data center, sistema e script (mudá-los compraria outra VPS ou reinstalaria o sistema).
- **Firewall só no ufw** dentro da VPS até o provider publicar `hostinger_vps_firewall`.
- **Banco no disco da VPS.** Sem volume separado, a proteção dos dados é o backup diário fora da VPS (rclone para um bucket S3 compatível fora da Hostinger), mais os backups da própria Hostinger.
- Systemd, Caddy, deploy pelo GitHub Actions, rollback e segredos continuam como no ADR 0010.

## Consequências
- Reinstalar ou trocar a VPS apaga o banco: a recuperação passa a ser restaurar o último backup externo. Testar a restauração deixa de ser opcional.
- O IP só muda se a VPS for trocada; nesse caso o DNS precisa ser atualizado (manualmente ou com `manage_dns`).
- O provider é pré-1.0: atualizações de versão são feitas de propósito, lendo o changelog, e conferidas com `terraform plan`.
- Quando o provider publicar o firewall gerenciado, ele entra como segunda camada (o ufw continua).
