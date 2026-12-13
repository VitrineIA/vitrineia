# Infraestrutura da VitrineIA com Terraform

Guia para subir e operar a produção da v2 sem o Laravel Forge. A decisão está no [ADR 0010](../adr/0010-infra-terraform.md); a spec é a issue #29.

> **Pronto para provisionar ≠ provisionado.** Este repositório tem tudo para criar a VPS, mas nada foi criado ainda. O primeiro `terraform apply` cria recursos pagos na DigitalOcean e só deve ser rodado por quem responde pela conta.

## Sumário

1. [O que vai ser criado](#1-o-que-vai-ser-criado)
2. [Terraform em 5 minutos, com os arquivos deste repo](#2-terraform-em-5-minutos-com-os-arquivos-deste-repo)
3. [Terraform e cloud-init no ciclo de vida da VPS](#3-terraform-e-cloud-init-no-ciclo-de-vida-da-vps)
4. [O que você precisa fornecer e quanto custa](#4-o-que-você-precisa-fornecer-e-quanto-custa)
5. [Passo a passo: da sua máquina até o primeiro deploy](#5-passo-a-passo-da-sua-máquina-até-o-primeiro-deploy)
6. [Operação do dia a dia](#6-operação-do-dia-a-dia)
7. [Recuperação de desastres](#7-recuperação-de-desastres)
8. [O que foi validado e o que não foi](#8-o-que-foi-validado-e-o-que-não-foi)

---

## 1. O que vai ser criado

```
                    Internet (80/443)
                          │
          Cloud Firewall DigitalOcean  (22 só das origens em ssh_allowed_cidrs)
                          │
   Reserved IP ──► Droplet Ubuntu 24.04  (ufw + fail2ban + unattended-upgrades)
                   ├─ Caddy :443 (Let's Encrypt automático)
                   │    ├─ vitrineia.app ─────────► 127.0.0.1:3000  vitrineia-app.service      (node server.js)
                   │    ├─ www.vitrineia.app ─────► 301 para vitrineia.app
                   │    └─ api.vitrineia.app ─────► 127.0.0.1:8000  vitrineia-core.service     (php + Swoole)
                   ├─ vitrineia-messenger.service   (messenger:consume async)
                   ├─ PostgreSQL 17                  (só socket local, auth peer, sem senha)
                   └─ Volume /mnt/vitrineia-data     (dados do Postgres, backups locais)
                          └─ vitrineia-db-backup.timer → pg_dump diário → bucket S3 (fora da VPS)
```

| Onde | O quê |
| --- | --- |
| `infra/terraform/` | Configuração Terraform: o que existe na DigitalOcean |
| `infra/cloud-init/cloud-init.yaml.tftpl` | O que a VPS faz no primeiro boot |
| `infra/host/bin/` | Scripts que ficam na VPS: `vitrineia-bootstrap`, `-deploy`, `-rollback`, `-db-backup`, `-db-restore`, `-status` |
| `infra/host/systemd/` | Units: `vitrineia-core`, `vitrineia-app`, `vitrineia-messenger`, backup (service + timer) |
| `infra/host/caddy/`, `infra/host/config/` | Caddyfile, PHP, SSH, PostgreSQL |
| `infra/env/*.env.example` | Modelos dos segredos (os `.env` reais ficam fora do Git) |
| `infra/scripts/` | `push-env.sh` (envia segredos), `sync-host.sh` (reaplica `infra/host`) |
| `.github/workflows/deploy.yml` | Testa, compila e publica o código (sem Terraform) |

Os apps rodam nativos, com systemd, sem Docker em produção. Cada unit:

- roda como `vitrineia` (usuário de sistema, sem shell e sem sudo);
- sobe no boot (`WantedBy=multi-user.target`) e reinicia se cair (`Restart=on-failure`; o worker usa `always`, porque sai sozinho a cada hora);
- manda stdout/stderr para o journald (`journalctl -u vitrineia-core`);
- lê a configuração de `/etc/vitrineia/runtime.env` (gerada pelo Terraform, sem segredos) e os segredos de `/etc/vitrineia/core.env` (`root:vitrineia`, `0640`), com `EnvironmentFile=`; os segredos nunca aparecem na linha de comando nem na unit;
- tem o sistema de arquivos só leitura, exceto o próprio diretório (`ProtectSystem=strict`, `ReadWritePaths=`).

Não há tarefas agendadas no código hoje (nenhum `#[AsCronTask]`/Scheduler); o único timer é o de backup. Quando surgir uma, crie um par `.service` + `.timer` em `infra/host/systemd/` no mesmo modelo do backup.

## 2. Terraform em 5 minutos, com os arquivos deste repo

### Declarativo: você descreve o destino, não o caminho

Com o Forge (ou com um script), você dá ordens: "crie um servidor", "instale o PHP". Rodar duas vezes cria dois servidores. Com o Terraform você descreve **como a infraestrutura deve estar**, e ele descobre o que fazer para chegar lá. Em `infra/terraform/main.tf`:

```hcl
resource "digitalocean_droplet" "main" {
  name   = local.name           # "vitrineia-production"
  region = var.region           # "nyc3"
  size   = var.droplet_size     # "s-2vcpu-4gb"
  image  = var.droplet_image    # "ubuntu-24-04-x64"
  ...
}
```

Isso não é "crie um droplet": é "deve existir um droplet com estas características". Rodar de novo, sem mudar nada, não faz nada.

### Como ele compara configuração e realidade

A cada `plan`, o Terraform:

1. lê a **configuração** (`*.tf`);
2. lê o **state** (`terraform.tfstate`), que é a memória dele: "o recurso `digitalocean_droplet.main` é o droplet de id 123456";
3. pergunta à API da DigitalOcean como esses recursos **estão agora** (refresh);
4. mostra a diferença, com um símbolo por recurso:

| Símbolo | Significa | Exemplo neste repo |
| --- | --- | --- |
| `+` create | não existe, vai criar | primeiro `apply`: tudo é `+` |
| `~` update in-place | muda sem recriar | trocar `droplet_size` (a VPS desliga por alguns minutos e volta maior) |
| `-/+` replace | destrói e cria outro | trocar `droplet_image` ou `region` |
| `-` destroy | vai apagar | tirar um domínio de `frontend_redirect_domains` com `manage_dns = true` |

**Leia o plan antes de todo apply.** Um `-/+` no `digitalocean_droplet.main` significa VPS nova (alguns minutos fora do ar; os dados do banco sobrevivem no volume, veja a seção 3). Um `-` no `digitalocean_volume.data` não deveria aparecer nunca, e o Terraform se recusa a fazê-lo por causa do `prevent_destroy`.

### As peças

**Provider** (`versions.tf`): o plugin que conversa com a API de um serviço. Usamos o oficial da DigitalOcean, com a versão travada em `.terraform.lock.hcl` (versionado):

```hcl
required_providers {
  digitalocean = { source = "digitalocean/digitalocean", version = "~> 2.0" }
}
provider "digitalocean" {}   # token vem de DIGITALOCEAN_TOKEN
```

**Resources** (`main.tf`, `firewall.tf`, `dns.tf`): cada bloco `resource "tipo" "nome"` é um objeto real. Um pode referenciar outro, e o Terraform deduz a ordem: o droplet usa `digitalocean_volume.data.id`, então o volume é criado antes.

**Variables** (`variables.tf`): os parâmetros. Têm padrão, descrição e validação. Os valores da sua conta ficam em `terraform.tfvars` (fora do Git; modelo em `terraform.tfvars.example`):

```hcl
acme_email            = "tech@vitrineia.app"
deploy_ssh_public_key = "ssh-ed25519 AAAA... github-actions-deploy"
```

**Outputs** (`outputs.tf`): o que o Terraform devolve depois do apply, por exemplo o IP e os valores para configurar o GitHub (`terraform output github_deploy_variables`).

**State** (`terraform.tfstate`): o mapa entre a configuração e os ids reais. Sem ele, o Terraform acha que nada existe e tentaria criar tudo de novo. Veja [State](#state-onde-fica-como-proteger-e-recuperar).

**Locals e templates**: `main.tf` monta o user data com `templatefile()`, juntando o `cloud-init.yaml.tftpl` com os arquivos de `infra/host` (em base64). É assim que scripts e units chegam à VPS.

### init → plan → apply

```bash
terraform -chdir=infra/terraform init     # baixa o provider (conforme o lock), prepara o state
terraform -chdir=infra/terraform plan -out=tfplan   # calcula e mostra a diferença; não muda nada
terraform -chdir=infra/terraform apply tfplan       # executa exatamente o plano revisado
```

`make infra-init`, `make infra-plan` e `make infra-apply` fazem o mesmo. Aplicar o arquivo `tfplan` (e não um `apply` solto) garante que o que roda é o que você leu.

### destroy

`terraform destroy` apaga tudo que está no state. Aqui ele **falha de propósito**, porque o volume de dados tem `prevent_destroy = true`. Isso protege o banco de um comando distraído. Para apagar só a VPS (mantendo volume e dados):

```bash
terraform -chdir=infra/terraform destroy -target=digitalocean_droplet.main
```

Isso remove também o que depende dela (firewall, atribuição do IP e o projeto). O reserved IP fica e passa a ser cobrado enquanto estiver sem VPS. Para desmontar o ambiente inteiro, inclusive os dados, alguém precisa apagar o `prevent_destroy` do volume num commit: é uma decisão explícita, não um comando.

### State: onde fica, como proteger e recuperar

- **Onde**: `infra/terraform/terraform.tfstate`, na máquina de quem rodou o apply (está no `.gitignore`).
- **O que tem**: ids, IPs, nomes, chaves **públicas** e o user data renderizado (sem segredos, por construção: o token vem do ambiente e os segredos dos apps nunca passam pelo Terraform). Mesmo assim trate como confidencial: ele descreve a infraestrutura.
- **Proteger**: depois de cada apply, guarde uma cópia cifrada fora do notebook (1Password, por exemplo):

  ```bash
  cp infra/terraform/terraform.tfstate ~/Backups/vitrineia-tfstate-$(date +%F).json
  ```

- **Quando houver mais de um operador**: mova o state para um bucket com bloqueio. Crie um bucket privado no Spaces (ou S3), acrescente ao `versions.tf`:

  ```hcl
  backend "s3" {
    bucket                      = "vitrineia-terraform"
    key                         = "production/terraform.tfstate"
    region                      = "us-east-1"            # exigido pelo backend; o Spaces ignora
    endpoints                   = { s3 = "https://nyc3.digitaloceanspaces.com" }
    skip_credentials_validation = true
    skip_requesting_account_id  = true
    skip_metadata_api_check     = true
    skip_region_validation      = true
    skip_s3_checksum            = true
    use_lockfile                = true
  }
  ```

  e rode `terraform init -migrate-state` com `AWS_ACCESS_KEY_ID`/`AWS_SECRET_ACCESS_KEY` da chave do Spaces no ambiente. Ligue o versionamento do bucket.
- **Recuperar um state perdido**: os recursos continuam existindo; reimporte-os (ids no painel ou com `doctl`):

  ```bash
  cd infra/terraform
  terraform import digitalocean_droplet.main <droplet-id>
  terraform import digitalocean_volume.data <volume-id>
  terraform import digitalocean_reserved_ip.main <ip>
  terraform import digitalocean_reserved_ip_assignment.main <ip>,<droplet-id>
  terraform import digitalocean_firewall.main <firewall-id>
  terraform import digitalocean_ssh_key.operator <ssh-key-id>
  terraform import digitalocean_project.main <project-id>
  terraform plan    # deve mostrar pouca ou nenhuma mudança
  ```

## 3. Terraform e cloud-init no ciclo de vida da VPS

```
 sua máquina                         DigitalOcean                         VPS
 ───────────                         ────────────                         ───
 terraform apply ──► API: cria volume, chave SSH, droplet(user_data), IP, firewall
                                           │
                                           └──► 1º boot: cloud-init lê o user_data
                                                  ├─ cria admin e deploy com as chaves públicas
                                                  ├─ grava infra/host em /usr/local/sbin, /etc/systemd, /etc/caddy...
                                                  └─ roda vitrineia-bootstrap
                                                       ├─ repositórios oficiais: PHP 8.4, PostgreSQL 17, Node 22, Caddy
                                                       ├─ monta o volume; cria OU reaproveita o banco nele
                                                       ├─ ssh só chave, ufw, fail2ban, journald, atualizações
                                                       └─ habilita as units (sobem quando houver release)
 GitHub Actions (deploy.yml) ─── SSH (deploy) ──► vitrineia-deploy: release, migrations, restart, health
```

- O **Terraform** cuida do que existe *em volta* da VPS e de criá-la. Ele não entra na máquina.
- O **cloud-init** roda **uma vez**, no primeiro boot, e deixa a VPS pronta. O log fica em `/var/log/vitrineia-bootstrap.log`.
- O **deploy** (GitHub Actions) muda só o código, quantas vezes quiser, sem Terraform.

Por isso o `main.tf` tem `ignore_changes = [user_data]`: mudar um script em `infra/host` não recria a VPS. Para levar a mudança para a VPS existente use `make infra-sync-host`; para testá-la numa VPS nova, `terraform apply -replace=digitalocean_droplet.main`.

**Recriar a VPS preserva os dados**: o PostgreSQL mora no volume (`/mnt/vitrineia-data`), que tem `prevent_destroy`. O bootstrap da VPS nova encontra o diretório de dados e uma cópia da configuração no volume e registra o cluster existente em vez de criar um vazio. As releases do código não ficam no volume: depois de recriar, rode um deploy.

## 4. O que você precisa fornecer e quanto custa

| Item | Para quê | Onde entra |
| --- | --- | --- |
| Conta DigitalOcean + **token de API** com escrita | Terraform criar os recursos | `export DIGITALOCEAN_TOKEN=...` na sua máquina |
| **Domínio** e acesso ao DNS | Registros A de `vitrineia.app`, `www` e `api` | No seu provedor de DNS (ou `manage_dns = true` se estiver na DO) |
| **Sua chave SSH** pública | Usuário `admin` (sudo) | `operator_ssh_public_key_path` |
| **Par de chaves de deploy** | GitHub Actions entrar como `deploy` | pública em `deploy_ssh_public_key`; privada no secret `DEPLOY_SSH_KEY` |
| E-mail para o Let's Encrypt | Aviso de certificado | `acme_email` |
| `APP_SECRET`, `JWT_SECRET` | Symfony e tokens | `infra/env/core.env` |
| SMTP de produção | E-mails (verificação, convite, senha) | `MAILER_DSN`, `MAILER_FROM` |
| Google OAuth de produção | Login com Google | `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` |
| Bucket S3 compatível + chave | Backup fora da VPS | `infra/env/backup.env` |

**O que gera cobrança** (preços de referência da DigitalOcean em dez/2026; confira em digitalocean.com/pricing):

| Recurso | Padrão | Custo aproximado |
| --- | --- | --- |
| Droplet `s-2vcpu-4gb` | sempre | ~US$ 24/mês (inclui 4 TB de tráfego) |
| Volume 20 GB | sempre | ~US$ 2/mês |
| Backups do droplet | `droplet_backups = false` | +20% do droplet se ligar |
| Reserved IP | atribuído à VPS | grátis atribuído; ~US$ 5/mês se ficar sem VPS |
| Spaces (backup) | você cria | ~US$ 5/mês (250 GB) |
| Firewall, DNS, monitoramento, projeto | | grátis |

A cobrança é por hora: criar, testar e destruir a VPS no mesmo dia custa centavos. O volume continua cobrando até ser apagado.

## 5. Passo a passo: da sua máquina até o primeiro deploy

### 5.1 Ferramentas (macOS)

```bash
brew install hashicorp/tap/terraform jq
```

```bash
terraform version   # 1.6 ou mais novo
```

### 5.2 Credencial da DigitalOcean

Crie um token em *API → Tokens* (escopo de escrita). Ele fica só no ambiente do seu terminal:

```bash
export DIGITALOCEAN_TOKEN="dop_v1_..."   # não grave em arquivo do repo
```

### 5.3 Chaves SSH

A sua (se ainda não tiver):

```bash
ssh-keygen -t ed25519 -C "seu-email" -f ~/.ssh/id_ed25519
```

A do deploy, exclusiva do GitHub Actions:

```bash
ssh-keygen -t ed25519 -N '' -C github-actions-deploy -f ~/.ssh/vitrineia_deploy
```

### 5.4 Variáveis

```bash
cp infra/terraform/terraform.tfvars.example infra/terraform/terraform.tfvars
```

Preencha `acme_email` e `deploy_ssh_public_key` (conteúdo de `~/.ssh/vitrineia_deploy.pub`). Revise região, tamanho e domínios.

### 5.5 init, plan, apply

```bash
make infra-init
```

```bash
make infra-check
```

```bash
make infra-plan
```

No primeiro plan você deve ver só criações (`+`): `Plan: 7 to add, 0 to change, 0 to destroy`, com `digitalocean_ssh_key.operator`, `digitalocean_volume.data`, `digitalocean_droplet.main`, `digitalocean_reserved_ip.main`, `digitalocean_reserved_ip_assignment.main`, `digitalocean_firewall.main`, `digitalocean_project.main` (e `digitalocean_record.a[...]` se `manage_dns = true`). Nenhum `-` nem `-/+`. Estando certo:

```bash
make infra-apply
```

```bash
make infra-output
```

### 5.6 DNS

Crie (ou altere) os registros A de `vitrineia.app`, `www.vitrineia.app` e `api.vitrineia.app` para o `reserved_ip` (TTL 300). Hoje `vitrineia.app` serve a v1: trocar o registro é o corte de produção. Se preferir validar antes, use subdomínios temporários (`frontend_domain = "v2.vitrineia.app"`, `api_domain = "api-v2.vitrineia.app"`).

### 5.7 Esperar o bootstrap

```bash
ssh admin@$(terraform -chdir=infra/terraform output -raw reserved_ip) 'cloud-init status --wait && tail -n 5 /var/log/vitrineia-bootstrap.log'
```

Leva de 5 a 10 minutos. `status: done` e "vitrineia-bootstrap concluído" no log indicam sucesso.

### 5.8 Segredos dos apps

```bash
cp infra/env/core.env.example infra/env/core.env
```

```bash
cp infra/env/backup.env.example infra/env/backup.env
```

Preencha os dois (gere segredos com `openssl rand -hex 32`) e envie:

```bash
make infra-env
```

Eles vão por SSH para `/etc/vitrineia/core.env` (`root:vitrineia 0640`) e `/etc/vitrineia/backup.env` (`root 0600`). Não passam pelo Terraform, pelo user data, pelo GitHub nem pelo Git.

### 5.9 GitHub: environment, variables e secrets

```bash
gh api -X PUT repos/VitrineIA/vitrineia/environments/production
```

```bash
IP=$(terraform -chdir=infra/terraform output -raw reserved_ip)
```

```bash
gh variable set DEPLOY_HOST --env production --body "$IP"
```

```bash
gh variable set DEPLOY_USER --env production --body deploy
```

```bash
gh variable set NEXT_PUBLIC_SITE_URL --env production --body https://vitrineia.app
```

```bash
gh variable set NEXT_PUBLIC_API_URL --env production --body https://api.vitrineia.app
```

```bash
gh variable set PUBLIC_HEALTH_URL --env production --body https://api.vitrineia.app/health
```

```bash
gh secret set DEPLOY_SSH_KEY --env production < ~/.ssh/vitrineia_deploy
```

Chave do host (confira que o IP é o da VPS recém-criada; é a primeira conexão):

```bash
ssh-keyscan -t ed25519 "$IP" | gh secret set DEPLOY_KNOWN_HOSTS --env production
```

Por último, ligue o deploy (variable do **repositório**, não do environment, porque o job de testes a lê):

```bash
gh variable set DEPLOY_ENABLED --body true
```

Enquanto `DEPLOY_ENABLED` não for `true`, merges na `main` não mudam produção.

### 5.10 Primeiro deploy

```bash
gh workflow run deploy.yml --ref main -f action=deploy
```

```bash
gh run watch
```

O workflow roda os testes dos dois apps, compila a API (`composer --no-dev`) e o Next.js (`standalone`), envia os pacotes, e na VPS o `vitrineia-deploy` extrai a release, aquece o cache, faz um dump do banco, roda as migrations, troca os symlinks, reinicia os serviços e confere `/health`. No fim o job testa as URLs públicas.

Depois disso, cada push na `main` publica sozinho (depois dos testes).

## 6. Operação do dia a dia

### Conferir

```bash
make infra-status
```

Mostra release no ar, estado das units, `/health`, últimos backups, timer e disco. Na VPS (`make infra-ssh`):

```bash
systemctl status vitrineia-core vitrineia-app vitrineia-messenger caddy postgresql@17-main
```

```bash
curl -s http://127.0.0.1:8000/health
```

### Logs

```bash
journalctl -u vitrineia-core -f
```

```bash
journalctl -u vitrineia-app -u vitrineia-messenger --since "1 hour ago"
```

```bash
journalctl -u caddy -n 100
```

```bash
journalctl -u vitrineia-db-backup -n 50
```

O deploy fica no log do GitHub Actions e em `/srv/vitrineia/deploys.log`.

### Rollback

O deploy já volta sozinho se o health check falhar. Para voltar à mão para a release anterior (ela continua na VPS; são mantidas as 5 últimas):

```bash
gh workflow run deploy.yml --ref main -f action=rollback
```

ou, na VPS:

```bash
sudo vitrineia-rollback --list
```

```bash
sudo vitrineia-rollback
```

Para uma release específica, `sudo vitrineia-rollback 20261213T120000Z-abcdef123456` (ou `-f release_id=...` no workflow). Para republicar um commit que já não está na VPS, crie uma tag nele e rode o workflow a partir dela (`gh workflow run deploy.yml --ref <tag> -f action=deploy`).

**Rollback não desfaz migrations.** Escreva migrations compatíveis com a versão anterior (adicionar coluna nula, nunca renomear/remover na mesma release que muda o código). Se uma migration quebrar a release anterior, restaure o dump `pre-deploy-<release>` (abaixo).

### Backups e restauração

- Diário às 03:30 (`backup_on_calendar`), `pg_dump -Fc` em `/mnt/vitrineia-data/backups` (7 dias) e cópia para `BACKUP_REMOTE`. Configure a retenção no bucket (regra de ciclo de vida, por exemplo 30 dias).
- Antes de cada deploy: `vitrineia-pre-deploy-<release>.dump` (14 dias, só local).
- Sem `backup.env`, a unit de backup falha de propósito (aparece em `systemctl --failed`).

```bash
sudo vitrineia-db-backup
```

```bash
sudo vitrineia-db-restore --list-remote
```

```bash
sudo vitrineia-db-restore --remote vitrineia-20261213T063000Z.dump
```

ou de um arquivo local: `sudo vitrineia-db-restore /mnt/vitrineia-data/backups/vitrineia-pre-deploy-<release>.dump`. A restauração pede confirmação, faz um dump de segurança, para a API e o worker e sobe tudo de volta no fim. Teste a restauração de vez em quando numa VPS descartável.

### Mudanças de infraestrutura

| Quero... | Como |
| --- | --- |
| VPS maior | `droplet_size` no tfvars → `make infra-plan` (deve ser `~`) → `make infra-apply`. Alguns minutos fora do ar. |
| Mais disco para o banco | `data_volume_size_gb` → plan/apply → na VPS `sudo resize2fs /dev/disk/by-id/scsi-0DO_Volume_vitrineia-production-data` |
| Mudar domínio, portas, workers do Swoole | tfvars → plan/apply (não recria a VPS) → `make infra-sync-host` → reiniciar os apps |
| Mudar um script ou unit de `infra/host` | PR → merge → `make infra-sync-host` |
| Testar o bootstrap do zero | `terraform apply -replace=digitalocean_droplet.main` (dados preservados; depois rode um deploy) |

## 7. Recuperação de desastres

| Situação | O que fazer |
| --- | --- |
| App caiu | O systemd reinicia. Se não voltar: `journalctl -u vitrineia-core -n 200`, `sudo vitrineia-rollback`. |
| Deploy ruim | Rollback (seção 6). Se o banco foi afetado: `vitrineia-db-restore` do `pre-deploy-<release>`. |
| VPS corrompida ou inacessível | `terraform apply -replace=digitalocean_droplet.main`, esperar o bootstrap, `make infra-env`, atualizar `DEPLOY_KNOWN_HOSTS` (chave nova do host), rodar o deploy. O IP e os dados ficam. |
| Volume perdido | Remova o `prevent_destroy` num commit, `terraform apply -replace=digitalocean_volume.data -replace=digitalocean_droplet.main`, depois `make infra-env`, deploy (migrations criam o schema) e `sudo vitrineia-db-restore --remote <último dump>`. |
| Perdi o state | Reimporte (seção 2, "State"). |
| Perdi o acesso SSH | Console web da DigitalOcean (*Access → Recovery Console*) ou adicione a chave nova no painel e recrie a VPS. |
| Token vazou | Revogue na DigitalOcean e gere outro; nada no repositório guarda o token. |

## 8. O que foi validado e o que não foi

Validado neste PR (sem conta da DigitalOcean):

- `terraform fmt -check`, `terraform init` e `terraform validate` (Terraform 1.17, provider `digitalocean` 2.111).
- `terraform plan` com valores de teste e sem token: `Plan: 7 to add, 0 to change, 0 to destroy`, só criações. Como não há state nem data sources, o plan não consulta a API; ele confirma a configuração, não a conta (limites, tamanhos e região disponíveis).
- User data renderizado com valores de teste: 41 KB (limite da DigitalOcean: 64 KB) e `cloud-init schema` válido.
- `systemd-analyze verify` nas cinco units; `visudo -c` no sudoers; `sshd -t` na configuração de SSH; `shellcheck` nos scripts; `caddy validate` no Caddyfile.
- Leitura real dos `EnvironmentFile` pelo systemd (JSON do Swoole, barra invertida do `APP_RUNTIME`, aspas do `MAILER_FROM`).
- Em container Ubuntu 24.04 com systemd: bootstrap completo, PostgreSQL criado no "volume" (loop device), recriação simulada da VPS reaproveitando o banco, autenticação peer, backup e restauração, e um deploy com os artefatos reais dos dois apps (API respondendo `/health` com `"runtime":"swoole"` e Next.js respondendo na porta interna).
- CI (`ci.yml`, job `Infra`) repete as validações estáticas a cada PR que mexe em `infra/`.

**Não validado** (exige conta e autorização):

- `terraform plan` contra uma conta real e `terraform apply` (não havia token; o apply exige autorização).
- cloud-init num droplet real (montagem do volume pelo id do disco, firewall da DO, reserved IP).
- Emissão de certificado pelo Let's Encrypt (exige DNS apontando para a VPS).
- O workflow `deploy.yml` contra uma VPS real (envio por SSH, health check público).
- Envio do backup para o bucket (`rclone`).
