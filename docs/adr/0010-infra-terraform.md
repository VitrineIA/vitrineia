# ADR 0010: Infraestrutura com Terraform e deploy pelo GitHub Actions (sem Laravel Forge)

- **Status:** Aceito; provedor, bootstrap e dados substituídos pelo [ADR 0011](0011-vps-hostinger.md) (Hostinger)
- **Data:** 2026-12-13
- **Spec:** #29

## Contexto
A v1 roda num droplet da DigitalOcean montado e publicado pelo Laravel Forge: o servidor foi configurado à mão no painel e o deploy chama `forge deploy`. Nada disso está versionado, então não dá para recriar o ambiente, revisar uma mudança de infraestrutura num PR nem saber o que está instalado. A v2 (Symfony + Swoole e Next.js, ADRs 0002, 0004 e 0009) ainda não tinha caminho para produção.

## Decisão
- **Provisionamento declarativo com Terraform CLI**, rodado da máquina do operador, em `infra/terraform`. Provider oficial `digitalocean/digitalocean` (a conta da v1 já é DigitalOcean). Recursos: droplet Ubuntu 24.04, volume de dados, reserved IP, cloud firewall, chave SSH, projeto e, opcionalmente, DNS.
- **Bootstrap por cloud-init** (`infra/cloud-init`), com scripts, units systemd e configuração em `infra/host`. Tudo roda nativo, sem Docker em produção: PHP 8.4 + Swoole, Node 22, PostgreSQL 17 e Caddy (HTTPS automático) na mesma VPS.
- **Deploy de código separado** em `.github/workflows/deploy.yml`: testa (reusa o `ci.yml`), compila os dois apps no runner, envia por SSH para o usuário `deploy` (sudo só para `vitrineia-deploy`/`vitrineia-rollback`/`vitrineia-status`) e troca releases por symlink, com migrations, health check e rollback automático. Não usa Terraform.
- **Segredos fora do Terraform**: o token da DigitalOcean vem de `DIGITALOCEAN_TOKEN`; os segredos dos apps vão por SSH para `/etc/vitrineia/*.env` (`make infra-env`). User data e state guardam só chaves públicas e configuração.
- **Banco na VPS, dados num volume** com `prevent_destroy`, autenticação peer pelo socket (sem senha), backup diário com `pg_dump` enviado para um bucket S3 compatível.

## Consequências
- O ambiente pode ser recriado do zero com `terraform apply` + um deploy, e mudanças de infraestrutura passam por PR e `terraform plan`.
- Um único servidor: sem alta disponibilidade. Recriar a VPS leva alguns minutos de indisponibilidade; os dados ficam no volume.
- Rollback de código não desfaz migrations: migrations precisam ser compatíveis com a release anterior (expand/contract). O deploy faz um dump antes de migrar.
- Mudanças em `infra/host` não recriam a VPS (o Terraform ignora o `user_data` depois da criação): são aplicadas com `make infra-sync-host`.
- O plano gratuito do GitHub não oferece revisores obrigatórios em environments de repositório privado. O deploy fica atrás da variable `DEPLOY_ENABLED`; com GitHub Team, ligar "Required reviewers" no environment `production`.
- O ADR 0004 previa a Vercel para o front; com o site e o painel na mesma VPS, a hospedagem inicial passa a ser a VPS (Vercel continua possível no futuro).
