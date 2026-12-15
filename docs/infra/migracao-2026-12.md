# Relatório: saída do Forge e migração para a VPS Hostinger (dez/2026)

O que foi feito, como a VPS está hoje, como olhar e o que falta. O guia de operação continua em [terraform.md](terraform.md); as decisões estão nos ADRs [0010](../adr/0010-infra-terraform.md), [0011](../adr/0011-vps-hostinger.md) e [0012](../adr/0012-sites-laravel-na-vps.md).

## 1. Estado em 15/12/2026

| Site | Onde roda | Estado |
| --- | --- | --- |
| **devafora.com** (Laravel 13, PHP 8.5) | VPS, `/srv/sites/devafora` | No ar (200 pelo Cloudflare). `www` redireciona. Dados migrados do MySQL para o PostgreSQL. |
| **hintify.io** (Laravel 13, PHP 8.5) | VPS, `/srv/sites/hintify` | No ar (200 pelo Cloudflare). `www` redireciona. Sem dados (o banco antigo estava vazio). |
| **vitrineia.app** (Next.js) e **api.vitrineia.app** (Symfony + Swoole, PHP 8.4) | VPS, `/srv/vitrineia` | Rodando na VPS (`/health` ok). **Falta o DNS** do Cloudflare apontar para a VPS; o certificado sai sozinho depois disso. |

VPS: Hostinger KVM 1 (1 vCPU, 4 GB, 50 GB), Ubuntu 24.04, id `1760407`, IP **187.77.39.214**, hostname `sahdoio`.

## 2. Linha do tempo

1. **13/12. Infra como código (PRs #30 e #32).** Terraform, post-install script, units systemd, Caddy, deploy pelo GitHub Actions e backups, primeiro para DigitalOcean e depois para Hostinger.
2. **13/12. Backup do servidor do Forge.** Dump das bases MySQL `forge` (devafora) e `hintify`:
   - salvo em `~/Backups/sahdoio-forge-2026-12-13/`;
   - cópia do devafora em `~/Workspace/devafora/storage/app/private/backups/2026-12-13-forge/`, fora do Git porque o repositório é público;
   - restauração testada num MySQL local, com as mesmas contagens do servidor.
3. **13/12. devafora local no MySQL do Docker**, com o dump restaurado (commit `d098ba7` no `sahdoio/devafora`).
4. **15/12. Sites apagados no Forge**: devafora.com e hintify.io fora (erro 525 no Cloudflare), vitrineia.app fora (522).
5. **15/12. Infra para os três sites na mesma VPS (PR #34).** Variável `laravel_sites`, PHP 8.5-FPM ao lado do PHP 8.4, Redis, deploy de sites Laravel.
6. **15/12. VPS reconfigurada por SSH com o post-install script gerado pelo Terraform**, sem `terraform apply`. Ele:
   - criou os usuários `admin` e `deploy`;
   - instalou PHP 8.4 + Swoole, PHP 8.5-FPM, Node 22, PostgreSQL 17, Redis e Caddy;
   - ativou o ufw e o fail2ban;
   - desligou o login de root e o nginx do Forge.
7. **15/12. Deploys.**
   - devafora: código do `origin/main`, migrations no PostgreSQL e importação dos dados (13 inscrições, 7 links, 1 usuário, 1 perfil);
   - hintify: código do `origin/main`;
   - VitrineIA: release compilada localmente, com 3 migrations.
8. **15/12. MySQL e supervisor do Forge desligados**, para liberar memória. Os dados continuam no disco.

### Problemas encontrados e como foram resolvidos

| Problema | Causa | Solução |
| --- | --- | --- |
| `apt-get update` falhou | O Forge usava um espelho do PPA do PHP (`ppa.setup-php.com`) marcado como descontinuado | Lista movida para `/root/ondrej-php.list.forge-bak`; o bootstrap passou a usar o PPA oficial |
| Usuário `admin` não foi criado | A imagem já tinha um grupo `admin` | O script agora reaproveita o grupo existente |
| SSH recusado por ~10 min | O fail2ban bloqueou meu IP depois de tentativas de login como root (já desligado) | Esperar o bloqueio expirar; usar sempre `admin` |
| devafora deu 500 no primeiro deploy | O `optimize` gravou caminhos da pasta temporária da release | O `optimize` agora roda com a release já no lugar final |
| A volta automática apontou `current` para si mesmo | No primeiro deploy não existe release anterior | A volta só acontece quando há release anterior |

## 3. O que roda na VPS

| Serviço (systemd) | O quê |
| --- | --- |
| `caddy` | HTTPS (Let's Encrypt) e roteamento dos 3 domínios. Único processo nas portas 80/443 |
| `php8.5-fpm` | Pools `site-devafora` e `site-hintify`, cada um com seu usuário |
| `vitrineia-site-queue@devafora` | Fila do devafora (`queue:work`) |
| `vitrineia-core` | API da VitrineIA (Symfony + Swoole, PHP 8.4), em 127.0.0.1:8000 |
| `vitrineia-messenger` | Worker da API (`messenger:consume async`) |
| `vitrineia-app` | Next.js da VitrineIA, em 127.0.0.1:3000 |
| `postgresql@17-main` | Bancos `vitrineia`, `devafora` e `hintify` (só socket local, autenticação peer) |
| `redis-server` | Só 127.0.0.1 |
| `vitrineia-db-backup.timer` | Dump diário do banco `vitrineia` às 03:30 (falha até existir o `backup.env`) |
| `ufw`, `fail2ban` | Firewall (22, 80, 443) e bloqueio de força bruta no SSH |

Desligados e sem uso: `mysql`, `supervisor` e `nginx` (sobras do Forge).

| Caminho | O quê |
| --- | --- |
| `/srv/sites/<site>/current` | Release no ar de cada site Laravel (as 5 últimas ficam em `releases/`) |
| `/srv/sites/<site>/shared/.env` | Configuração do site (`root:<site>`, 0640) |
| `/srv/sites/<site>/shared/storage` | Logs, sessões, cache e uploads do site |
| `/srv/vitrineia/{core,app}/current` | Release no ar da VitrineIA |
| `/etc/vitrineia/core.env` | Segredos da API da VitrineIA |
| `/etc/caddy/Caddyfile` | Domínios e roteamento |
| `/var/log/vitrineia-post-install.log`, `/var/log/vitrineia-bootstrap.log` | Logs da preparação da VPS |

## 4. Como olhar a VPS

Entrar (sua chave `~/.ssh/id_rsa`; root não entra mais por SSH):

```bash
ssh admin@187.77.39.214
```

Resumo da VitrineIA (release, serviços, health, backups, disco):

```bash
sudo vitrineia-status
```

Estado de todos os serviços:

```bash
systemctl status caddy php8.5-fpm postgresql@17-main redis-server vitrineia-core vitrineia-app vitrineia-messenger vitrineia-site-queue@devafora
```

Logs:

```bash
journalctl -u caddy -f
```

```bash
sudo tail -f /srv/sites/devafora/shared/storage/logs/laravel.log
```

```bash
journalctl -u vitrineia-core -u vitrineia-app -n 100
```

Bancos (cada usuário de sistema entra no seu banco, sem senha):

```bash
sudo -u devafora psql devafora
```

```bash
sudo -u postgres psql -c '\l'
```

Memória e disco:

```bash
free -h && df -h /
```

Se o SSH falhar: terminal no navegador do hPanel (*VPS → Console web*).

## 5. Como publicar de novo

| Site | Comando (na sua máquina, a partir de `vitrineia/`) |
| --- | --- |
| devafora | `VITRINEIA_HOST=187.77.39.214 make site-deploy SITE=devafora REPO=~/Workspace/devafora` |
| hintify | `VITRINEIA_HOST=187.77.39.214 make site-deploy SITE=hintify REPO=~/Workspace/hintify.io` |
| VitrineIA | Pelo GitHub Actions (`deploy.yml`), depois de configurar o environment `production` (guia, seção 5.9) |

O `make site-deploy` publica o que está no `origin/main` do repositório (não o que estiver sem commit) e volta sozinho para a release anterior se o site responder 5xx. `VITRINEIA_HOST` deixa de ser necessário depois do `terraform import`.

## 6. Pendências

| # | O quê | Quem | Por quê |
| --- | --- | --- | --- |
| 1 | DNS no Cloudflare: `vitrineia.app`, `www.vitrineia.app` e `api.vitrineia.app` → A 187.77.39.214 | Você | Sem isso o vitrineia.app continua fora |
| 2 | SMTP de produção da VitrineIA (`MAILER_DSN` em `infra/env/core.env`, depois `make infra-env`) | Você | Hoje os e-mails são descartados (`null://`) |
| 3 | Google OAuth de produção (`GOOGLE_CLIENT_ID`/`SECRET`) | Você | O login com Google não funciona até lá |
| 4 | E-mail dos sites Laravel (`MAIL_*` no `.env` de cada site) | Você | devafora: `MAIL_MAILER=log`, e-mails vão para o log; hintify: `MAIL_MAILER=postmark`, sem token, então os envios falham |
| 5 | Bucket de backup (`infra/env/backup.env`) e backup dos bancos `devafora` e `hintify` | Você + próximo PR | O backup diário cobre só o banco `vitrineia` e ainda não tem destino |
| 6 | Token da Hostinger, `make infra-catalog`, ids no tfvars, `make infra-import VPS_ID=1760407`, `make infra-plan`/`apply` | Você | Põe a VPS sob o Terraform (state) |
| 7 | GitHub: environment `production`, secrets e `DEPLOY_ENABLED=true` (guia 5.9) | Você | Deploy automático da VitrineIA a cada merge |
| 8 | Snapshot da VPS no hPanel agora que está tudo no ar | Você | Ponto de restauração |
| 9 | O usuário do devafora: refazer a autenticação em dois fatores, se estava ligada | Você | O `APP_KEY` antigo se perdeu com o site do Forge |
| 10 | Remover o MySQL e os resíduos do Forge (`/home/forge`, pacotes, chaves) | Próximo passo | Já estão desligados; remover depois de confirmar que nada mais é necessário |
