# Infraestrutura da VitrineIA com Terraform (VPS Hostinger)

Guia para subir e operar a produção da v2 sem o Laravel Forge. As decisões estão nos ADRs [0010](../adr/0010-infra-terraform.md) (Terraform, systemd, deploy), [0011](../adr/0011-vps-hostinger.md) (Hostinger) e [0012](../adr/0012-sites-laravel-na-vps.md) (sites Laravel na mesma VPS); as specs são as issues #29, #31 e #33.

> **Pronto para provisionar ≠ provisionado.** Este repositório tem tudo para preparar a VPS, mas nada foi criado nem alterado ainda. O primeiro `terraform apply` pode **comprar uma VPS** na Hostinger e só deve ser rodado por quem responde pela conta.

## Sumário

1. [O que vai existir](#1-o-que-vai-existir)
2. [Terraform em 5 minutos, com os arquivos deste repo](#2-terraform-em-5-minutos-com-os-arquivos-deste-repo)
3. [Terraform e post-install script no ciclo de vida da VPS](#3-terraform-e-post-install-script-no-ciclo-de-vida-da-vps)
4. [O que você precisa fornecer e quanto custa](#4-o-que-você-precisa-fornecer-e-quanto-custa)
5. [Passo a passo: da sua máquina até o primeiro deploy](#5-passo-a-passo-da-sua-máquina-até-o-primeiro-deploy)
6. [Operação do dia a dia](#6-operação-do-dia-a-dia)
7. [Recuperação de desastres](#7-recuperação-de-desastres)
8. [O que foi validado e o que não foi](#8-o-que-foi-validado-e-o-que-não-foi)

---

## 1. O que vai existir

```
                    Internet (80/443)
                          │
   IP da VPS ──► VPS Hostinger, Ubuntu 24.04  (ufw + fail2ban + unattended-upgrades)
                   ├─ Caddy :443 (Let's Encrypt automático)
                   │    ├─ vitrineia.app ─────────► 127.0.0.1:3000  vitrineia-app.service      (node server.js)
                   │    ├─ www.vitrineia.app ─────► 301 para vitrineia.app
                   │    └─ api.vitrineia.app ─────► 127.0.0.1:8000  vitrineia-core.service     (php + Swoole)
                   ├─ vitrineia-messenger.service   (messenger:consume async)
                   │    ├─ devafora.com ──────────► PHP-FPM 8.5  pool site-devafora   (/srv/sites/devafora)
                   │    └─ hintify.io ────────────► PHP-FPM 8.5  pool site-hintify    (/srv/sites/hintify)
                   ├─ vitrineia-site-queue@devafora (queue:work)
                   ├─ Redis                          (só 127.0.0.1; cache dos sites Laravel)
                   └─ PostgreSQL 17                  (só socket local, auth peer, sem senha; um banco por site)
                          └─ vitrineia-db-backup.timer → pg_dump diário → bucket S3 (fora da Hostinger)
```

Os sites Laravel (devafora.com e hintify.io) vêm da variável `laravel_sites` e estão descritos na seção 6, "Sites Laravel".

O **Caddy** é o único processo exposto à internet. Ele recebe tudo nas portas 80/443, emite e renova os certificados HTTPS e encaminha pelo domínio: `api.` para o Swoole, o resto para o Next.js. O **Swoole** é o servidor de aplicação do PHP (mantém o Symfony carregado em memória); ele e o Next.js escutam só em `127.0.0.1`.

| Onde | O quê |
| --- | --- |
| `infra/terraform/` | Configuração Terraform: o que existe na conta Hostinger |
| `infra/host/post-install.sh.tftpl` | Script que prepara a VPS (o "cloud-init" da Hostinger) |
| `infra/host/bin/` | Scripts que ficam na VPS: `vitrineia-bootstrap`, `-deploy`, `-rollback`, `-db-backup`, `-db-restore`, `-status` |
| `infra/host/systemd/` | Units: `vitrineia-core`, `vitrineia-app`, `vitrineia-messenger`, backup (service + timer) |
| `infra/host/caddy/`, `infra/host/config/` | Caddyfile, PHP, SSH, PostgreSQL |
| `infra/env/*.env.example` | Modelos dos segredos (os `.env` reais ficam fora do Git) |
| `infra/scripts/` | `catalog.sh` (consulta a API), `bootstrap.sh` (VPS importada), `push-env.sh` (segredos), `sync-host.sh` (reaplica `infra/host`) |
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
resource "hostinger_vps" "main" {
  plan           = var.hostinger_plan   # "hostingercom-vps-kvm2-usd-1m"
  data_center_id = var.data_center_id   # de make infra-catalog
  template_id    = var.template_id      # Ubuntu 24.04
  ...
}
```

Isso não é "compre uma VPS": é "deve existir uma VPS com estas características". Rodar de novo, sem mudar nada, não faz nada.

### Como ele compara configuração e realidade

A cada `plan`, o Terraform:

1. lê a **configuração** (`*.tf`);
2. lê o **state** (`terraform.tfstate`), que é a memória dele: "o recurso `hostinger_vps.main` é a VPS de id 123456";
3. pergunta à API da Hostinger como esses recursos **estão agora** (refresh);
4. mostra a diferença, com um símbolo por recurso:

| Símbolo | Significa | Exemplo neste repo |
| --- | --- | --- |
| `+` create | não existe, vai criar | primeiro `apply`: chave SSH, script e (se não importou) a VPS |
| `~` update in-place | muda sem recriar | mudar `infra/host` atualiza o post-install script guardado na Hostinger |
| `-/+` replace | destrói e cria outro | um registro DNS que mudou de valor |
| `-` destroy | vai apagar | tirar um domínio com `manage_dns = true` |

**Leia o plan antes de todo apply.** Um `-` ou `-/+` em `hostinger_vps.main` não deveria aparecer nunca: o Terraform se recusa a fazê-lo (`prevent_destroy`), porque destruir a VPS cancela a assinatura e apaga o disco com o banco.

### As peças

**Provider** (`versions.tf`): o plugin que conversa com a API de um serviço. Usamos o oficial da Hostinger, com a versão travada em `.terraform.lock.hcl` (versionado). Ele ainda é 0.1.x: suba a versão de propósito, lendo o changelog.

```hcl
required_providers {
  hostinger = { source = "hostinger/hostinger", version = "~> 0.1.23" }
}
provider "hostinger" {}   # token vem de HOSTINGER_API_TOKEN
```

**Resources** (`main.tf`, `dns.tf`): cada bloco `resource "tipo" "nome"` é um objeto real. Um pode referenciar outro, e o Terraform deduz a ordem: a VPS usa `hostinger_vps_post_install_script.bootstrap.id`, então o script é criado antes.

| Recurso | O que é |
| --- | --- |
| `hostinger_vps_ssh_key.operator` | Sua chave pública, cadastrada na conta |
| `hostinger_vps_post_install_script.bootstrap` | O script que prepara a VPS |
| `hostinger_vps.main` | A VPS (comprada ou importada) |
| `hostinger_dns_record.a[...]` | Registros A, só com `manage_dns = true` |

**Variables** (`variables.tf`): os parâmetros. Têm padrão, descrição e validação. Os valores da sua conta ficam em `terraform.tfvars` (fora do Git; modelo em `terraform.tfvars.example`):

```hcl
data_center_id        = 13
template_id           = 1077
acme_email            = "tech@vitrineia.app"
deploy_ssh_public_key = "ssh-ed25519 AAAA... github-actions-deploy"
```

**Outputs** (`outputs.tf`): o que o Terraform devolve depois do apply, por exemplo o IP e os valores para configurar o GitHub (`terraform output github_deploy_variables`).

**State** (`terraform.tfstate`): o mapa entre a configuração e os ids reais. Sem ele, o Terraform acha que nada existe e tentaria comprar tudo de novo. Veja [State](#state-onde-fica-como-proteger-e-recuperar).

**Locals e templates**: `main.tf` monta o post-install script com `templatefile()`, juntando `infra/host/post-install.sh.tftpl` com os arquivos de `infra/host` (comprimidos com `base64gzip`, porque a API aceita no máximo 48 KB; hoje o script tem ~22 KB). É assim que scripts e units chegam à VPS.

### init → plan → apply

```bash
terraform -chdir=infra/terraform init     # baixa o provider (conforme o lock), prepara o state
terraform -chdir=infra/terraform plan -out=tfplan   # calcula e mostra a diferença; não muda nada
terraform -chdir=infra/terraform apply tfplan       # executa exatamente o plano revisado
```

`make infra-init`, `make infra-plan` e `make infra-apply` fazem o mesmo. Aplicar o arquivo `tfplan` (e não um `apply` solto) garante que o que roda é o que você leu.

### destroy

`terraform destroy` apaga tudo que está no state. Aqui ele **falha de propósito**, porque a VPS tem `prevent_destroy = true`: na Hostinger, destruir a VPS pelo Terraform cancela a assinatura e apaga o disco, com o banco.

- **Parar de gerenciar a VPS pelo Terraform, sem cancelar nada**: `terraform -chdir=infra/terraform state rm hostinger_vps.main`.
- **Encerrar a VPS de verdade**: faça um backup externo, depois cancele pelo hPanel (ou remova o `prevent_destroy` num commit revisado e rode `destroy`). É uma decisão explícita, não um comando.

### State: onde fica, como proteger e recuperar

- **Onde**: `infra/terraform/terraform.tfstate`, na máquina de quem rodou o apply (está no `.gitignore`).
- **O que tem**: ids, IP, nomes, chaves **públicas** e o post-install script (sem segredos, por construção: o token vem do ambiente e os segredos dos apps nunca passam pelo Terraform). Mesmo assim trate como confidencial: ele descreve a infraestrutura.
- **Proteger**: depois de cada apply, guarde uma cópia cifrada fora do notebook (1Password, por exemplo):

  ```bash
  cp infra/terraform/terraform.tfstate ~/Backups/vitrineia-tfstate-$(date +%F).json
  ```

- **Quando houver mais de um operador**: mova o state para um bucket S3 com bloqueio. Acrescente ao `versions.tf`:

  ```hcl
  backend "s3" {
    bucket       = "vitrineia-terraform"
    key          = "production/terraform.tfstate"
    region       = "sa-east-1"
    use_lockfile = true
  }
  ```

  e rode `terraform init -migrate-state` com `AWS_ACCESS_KEY_ID`/`AWS_SECRET_ACCESS_KEY` no ambiente. Ligue o versionamento do bucket. (R2 e B2 também servem, com `endpoints` e os `skip_*` do backend.)
- **Recuperar um state perdido**: a VPS continua existindo; reimporte-a. A chave SSH e o post-install script não têm import no provider: apague os antigos no hPanel (*VPS → Configurações → Chaves SSH* e *Post-install scripts*) e deixe o Terraform criá-los de novo.

  ```bash
  make infra-catalog              # mostra o id da VPS
  make infra-import VPS_ID=123456
  make infra-plan                 # deve mostrar só a chave e o script a criar
  ```

## 3. Terraform e post-install script no ciclo de vida da VPS

A Hostinger não recebe cloud-init. O equivalente é o **post-install script**: um script guardado na conta que a Hostinger roda como root logo depois de instalar o sistema. Há dois caminhos, e o script é o mesmo nos dois:

**Caminho A: VPS nova, comprada pelo Terraform**

```
 sua máquina                         Hostinger                            VPS
 ───────────                         ─────────                            ───
 terraform apply ──► API: cadastra a chave, guarda o script, COMPRA a VPS
                                           │
                                           └──► instala Ubuntu e roda o post-install script
                                                  ├─ cria admin e deploy com as chaves públicas
                                                  ├─ grava infra/host em /usr/local/sbin, /etc/systemd, /etc/caddy...
                                                  └─ roda vitrineia-bootstrap
                                                       ├─ repositórios oficiais: PHP 8.4, PostgreSQL 17, Node 22, Caddy
                                                       ├─ cria o banco vitrineia (encoding UTF8, locale C.UTF-8)
                                                       ├─ ssh só chave e sem root, ufw, fail2ban, journald, atualizações
                                                       └─ habilita as units (sobem quando houver release)
```

**Caminho B: VPS que você já tem (sem compra)**

```
 make infra-import VPS_ID=...   → o Terraform passa a conhecer a VPS (não reinstala nada)
 make infra-apply               → cadastra a chave e o script na conta
 make infra-bootstrap           → envia o mesmo script por SSH como root e roda
```

Use o caminho B só numa VPS **vazia** (Ubuntu 24.04 limpo) ou numa que você aceite reconfigurar: o bootstrap instala pacotes, troca a configuração do SSH (desliga o login de root) e ativa o ufw.

Nos dois caminhos:

- O **Terraform** cuida do que existe na conta e de criar a VPS. Ele não entra na máquina.
- O **post-install script** roda **uma vez** e deixa a VPS pronta. Logs: `/var/log/vitrineia-post-install.log` e `/var/log/vitrineia-bootstrap.log`.
- O **deploy** (GitHub Actions) muda só o código, quantas vezes quiser, sem Terraform.

Por isso o `main.tf` ignora mudanças em plano, data center, sistema e script da VPS: mudar um script em `infra/host` atualiza o script guardado na conta, mas não reinstala a VPS. Para levar a mudança para a VPS existente, use `make infra-sync-host`.

**O banco fica no disco da VPS.** A Hostinger não tem volume separado: reinstalar o sistema ou trocar de VPS apaga o PostgreSQL. A proteção é o backup externo diário (seção 6) e os backups da própria Hostinger. As releases do código também ficam no disco: depois de reinstalar, rode um deploy.

## 4. O que você precisa fornecer e quanto custa

| Item | Para quê | Onde entra |
| --- | --- | --- |
| Conta Hostinger + **token de API** (hPanel → Perfil → API) | Terraform e `make infra-catalog` | `export HOSTINGER_API_TOKEN=...` na sua máquina |
| Método de pagamento padrão na conta | Só para comprar VPS nova (caminho A) | hPanel (ou `payment_method_id`) |
| **Domínio** e acesso ao DNS | Registros A de `vitrineia.app`, `www` e `api` | No seu provedor de DNS (ou `manage_dns = true` se a zona estiver na Hostinger) |
| **Sua chave SSH** pública | Usuário `admin` (sudo) | `operator_ssh_public_key_path` |
| **Par de chaves de deploy** | GitHub Actions entrar como `deploy` | pública em `deploy_ssh_public_key`; privada no secret `DEPLOY_SSH_KEY` |
| E-mail para o Let's Encrypt | Aviso de certificado | `acme_email` |
| `APP_SECRET`, `JWT_SECRET` | Symfony e tokens | `infra/env/core.env` |
| SMTP de produção | E-mails (verificação, convite, senha) | `MAILER_DSN`, `MAILER_FROM` |
| Google OAuth de produção | Login com Google | `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` |
| Bucket S3 compatível **fora da Hostinger** + chave | Backup fora da VPS | `infra/env/backup.env` |

**O que gera cobrança:**

| Recurso | Quando | Custo |
| --- | --- | --- |
| VPS (padrão `hostingercom-vps-kvm2-usd-1m`: KVM 2, 2 vCPU, 8 GB, cobrança mensal) | só no caminho A (`apply` sem import) | o preço do plano; `make infra-catalog` lista os planos com preço (em centavos) e período. Planos de 12 ou 24 meses saem mais baratos por mês, mas cobram o período inteiro na compra |
| Bucket de backup | você cria | alguns dólares por mês para poucos GB (S3, R2 ou B2) |
| Chave SSH, post-install script, DNS da Hostinger | | grátis |

Diferente de provedores por hora, a Hostinger cobra o período do plano: **"subir para testar e apagar" não sai por centavos**. Para testar sem gasto novo, use o caminho B numa VPS que já existe, ou suba a VPS definitiva com subdomínios de teste (5.6) e só depois aponte o domínio principal.

## 5. Passo a passo: da sua máquina até o primeiro deploy

### 5.1 Ferramentas (macOS)

```bash
brew install hashicorp/tap/terraform jq
```

```bash
terraform version   # 1.6 ou mais novo
```

### 5.2 Credencial da Hostinger

Crie um token em *hPanel → Perfil → API*. Ele fica só no ambiente do seu terminal:

```bash
export HOSTINGER_API_TOKEN="..."   # não grave em arquivo do repo
```

Veja o que a conta oferece (só leitura, não compra nada):

```bash
make infra-catalog
```

Anote o `data_center_id` (São Paulo, se aparecer), o `template_id` do **Ubuntu 24.04** e, se já tiver uma VPS, o id dela.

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

Preencha `data_center_id`, `template_id`, `acme_email` e `deploy_ssh_public_key` (conteúdo de `~/.ssh/vitrineia_deploy.pub`). Revise plano e domínios. Numa VPS importada, use o data center e o sistema **dela**.

### 5.5 init, (import), plan, apply

```bash
make infra-init
```

```bash
make infra-check
```

Só no caminho B (VPS existente), antes do primeiro plan:

```bash
make infra-import VPS_ID=123456
```

```bash
make infra-plan
```

O que esperar no primeiro plan:

- **Caminho A**: `Plan: 3 to add, 0 to change, 0 to destroy`: `hostinger_vps_ssh_key.operator`, `hostinger_vps_post_install_script.bootstrap` e `hostinger_vps.main` (**esta é a compra**). Com `manage_dns = true`, mais um `hostinger_dns_record.a[...]` por domínio.
- **Caminho B**: `Plan: 2 to add, 0 to change, 0 to destroy`: só a chave e o script. A VPS não aparece (já está no state e nada nela muda).

Nenhum `-` nem `-/+`. Estando certo:

```bash
make infra-apply
```

```bash
make infra-output
```

### 5.6 DNS

Crie (ou altere) os registros A de `vitrineia.app`, `www.vitrineia.app` e `api.vitrineia.app` para o `server_ip` (TTL 300). Hoje `vitrineia.app` serve a v1: trocar o registro é o corte de produção. Para validar antes, use subdomínios de teste no tfvars (`frontend_domain = "beta.vitrineia.app"`, `frontend_redirect_domains = []`, `api_domain = "api-beta.vitrineia.app"`) e, quando estiver tudo certo, troque para os definitivos (seção 6, "Mudanças de infraestrutura").

O Caddy só consegue o certificado depois que o DNS aponta para a VPS; até lá ele tenta de novo sozinho.

### 5.7 Esperar o bootstrap

**Caminho A**: a Hostinger roda o script sozinha depois da instalação. Leva de 5 a 15 minutos. Confira:

```bash
ssh admin@$(terraform -chdir=infra/terraform output -raw server_ip) 'tail -n 3 /var/log/vitrineia-post-install.log'
```

**Caminho B**: rode o script pela sua máquina (entra como root, com a chave que você já usa nessa VPS):

```bash
make infra-bootstrap
```

Se a VPS não aceita root por SSH, use um usuário com sudo: `BOOTSTRAP_USER=ubuntu make infra-bootstrap`.

Nos dois casos, "vitrineia post-install concluído" no fim do log indica sucesso. A partir daí o acesso é `ssh admin@<ip>`; o root não entra mais por SSH.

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

Eles vão por SSH para `/etc/vitrineia/core.env` (`root:vitrineia 0640`) e `/etc/vitrineia/backup.env` (`root 0600`). Não passam pelo Terraform, pelo post-install script, pelo GitHub nem pelo Git.

### 5.9 GitHub: environment, variables e secrets

```bash
gh api -X PUT repos/VitrineIA/vitrineia/environments/production
```

```bash
IP=$(terraform -chdir=infra/terraform output -raw server_ip)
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

Chave do host (confira que o IP é o da VPS certa; é a primeira conexão):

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

Sem volume separado, **o backup externo é o que protege os dados**. Configure o `backup.env` antes de abrir para usuários e teste a restauração.

- Diário às 03:30 (`backup_on_calendar`), `pg_dump -Fc` em `/var/backups/vitrineia` (7 dias) e cópia para `BACKUP_REMOTE`. Use um bucket fora da Hostinger e configure a retenção nele (regra de ciclo de vida, por exemplo 30 dias).
- Antes de cada deploy: `vitrineia-pre-deploy-<release>.dump` (14 dias, só local).
- Sem `backup.env`, a unit de backup falha de propósito (aparece em `systemctl --failed`).
- A Hostinger também faz backups da VPS inteira (veja a frequência do seu plano no hPanel). Eles ajudam a recuperar a máquina, mas ficam na mesma conta: não substituem o bucket.

```bash
sudo vitrineia-db-backup
```

```bash
sudo vitrineia-db-restore --list-remote
```

```bash
sudo vitrineia-db-restore --remote vitrineia-20261213T063000Z.dump
```

ou de um arquivo local: `sudo vitrineia-db-restore /var/backups/vitrineia/vitrineia-pre-deploy-<release>.dump`. A restauração pede confirmação, faz um dump de segurança, para a API e o worker e sobe tudo de volta no fim.

### Sites Laravel

Cada entrada de `laravel_sites` no tfvars vira um site servido pelo mesmo Caddy, com PHP-FPM 8.5 (a VitrineIA usa PHP 8.4 + Swoole; os dois convivem):

```hcl
laravel_sites = {
  devafora = { domain = "devafora.com", redirect_domains = ["www.devafora.com"], queue_worker = true }
  hintify  = { domain = "hintify.io", redirect_domains = ["www.hintify.io"] }
}
```

| O quê | Onde |
| --- | --- |
| Usuário de sistema e papel/banco PostgreSQL | `devafora` (peer pelo socket, sem senha) |
| Código | `/srv/sites/devafora/releases/<id>`, com `current` apontando para a release no ar |
| `.env` e `storage` | `/srv/sites/devafora/shared` (o `.env` é `root:devafora 0640`) |
| Pool PHP-FPM | `/etc/php/8.5/fpm/pool.d/site-devafora.conf`, socket `/run/php/site-devafora.sock` |
| Fila (se `queue_worker = true`) | `vitrineia-site-queue@devafora` (`journalctl -u vitrineia-site-queue@devafora`) |

Publicar a partir do checkout local do site (empacota o `origin/main`, não o que estiver sem commit):

```bash
make site-deploy SITE=devafora REPO=~/Workspace/devafora
```

O primeiro deploy cria o `.env` a partir do `.env.example` do repositório, já apontando para o PostgreSQL local e o Redis, com um `APP_KEY` novo. Para mudar variáveis (SMTP, por exemplo), edite o `.env` na VPS e rode `php8.5 artisan optimize` como o usuário do site:

```bash
sudo -e /srv/sites/devafora/shared/.env
```

```bash
cd /srv/sites/devafora/current && sudo -u devafora php8.5 artisan optimize
```

Site novo: acrescente em `laravel_sites`, `make infra-plan` / `make infra-apply`, `make infra-sync-host` (cria usuário, banco e pool) e aponte o DNS para o `server_ip`.

### Mudanças de infraestrutura

| Quero... | Como |
| --- | --- |
| VPS maior | Upgrade de plano pelo hPanel (o disco e os dados ficam). O Terraform ignora o `plan` de uma VPS existente. |
| Mudar domínio, portas, workers do Swoole | tfvars → `make infra-plan` / `make infra-apply` (atualiza só o script guardado e o DNS, se gerenciado) → `make infra-sync-host` → reiniciar os apps |
| Mudar um script ou unit de `infra/host` | PR → merge → `make infra-apply` (atualiza o script guardado) → `make infra-sync-host` |
| Testar o bootstrap do zero | Numa VPS descartável (caminho B), ou num container Ubuntu 24.04 com systemd, como foi feito na validação (seção 8). |
| Subir a versão do provider | Mude `version` em `versions.tf`, `terraform init -upgrade`, leia o plan. |

## 7. Recuperação de desastres

| Situação | O que fazer |
| --- | --- |
| App caiu | O systemd reinicia. Se não voltar: `journalctl -u vitrineia-core -n 200`, `sudo vitrineia-rollback`. |
| Deploy ruim | Rollback (seção 6). Se o banco foi afetado: `vitrineia-db-restore` do `pre-deploy-<release>`. |
| VPS corrompida, mas acessível ao painel | Restaure um backup da Hostinger pelo hPanel. Ou reinstale: *hPanel → VPS → Sistema operacional → Ubuntu 24.04*, escolhendo o post-install script `vitrineia-production-bootstrap` (**apaga o disco**). Depois `make infra-env`, atualize `DEPLOY_KNOWN_HOSTS` (chave nova do host), rode o deploy (as migrations criam o schema) e `sudo vitrineia-db-restore --remote <último dump>`. |
| VPS perdida de vez | Compre outra (`terraform state rm hostinger_vps.main` e depois `make infra-plan` / `make infra-apply`), atualize o DNS para o IP novo e siga a linha acima a partir do `make infra-env`. |
| Perdi o state | Reimporte (seção 2, "State"). |
| Perdi o acesso SSH | Terminal no navegador do hPanel (*VPS → Terminal*); acrescente sua chave nova em `/home/admin/.ssh/authorized_keys`. |
| Token vazou | Revogue no hPanel e gere outro; nada no repositório guarda o token. |

## 8. O que foi validado e o que não foi

Validado (sem conta da Hostinger):

- `terraform fmt -check`, `terraform init` e `terraform validate` (Terraform 1.17, provider `hostinger` 0.1.23, a versão publicada; o schema dos recursos foi conferido com `terraform providers schema`).
- `terraform plan` com valores de teste e token falso: `Plan: 3 to add, 0 to change, 0 to destroy`, só criações. O plan não consulta a API para criar recursos, então confirma a configuração, não a conta (planos, data centers e templates disponíveis).
- Post-install script renderizado: ~22 KB (limite da API: 48 KB), `bash -n` e `shellcheck` limpos.
- Em container Ubuntu 24.04 com systemd, rodando **o script gerado como a Hostinger roda** (`/post_install`, como root): usuários `admin`/`deploy` com chaves, fuso, PHP 8.4 + Swoole, Node 22, Caddy, PostgreSQL 17 (UTF8, C.UTF-8), ufw, SSH sem root e sem senha. Depois, um deploy com os artefatos reais dos dois apps (`/health` com `"runtime":"swoole"`, Next.js 200), sudo restrito do `deploy`, backup local em `/var/backups/vitrineia` e uma segunda rodada do bootstrap sem perder nada.
- Validações anteriores que continuam valendo (ADR 0010): units, sudoers, sshd, Caddyfile, `EnvironmentFile`, rollback automático e manual, restauração de backup.
- CI (`ci.yml`, job `Infra`) repete as validações estáticas a cada PR que mexe em `infra/`, inclusive o limite de 48 KB.

**Não validado** (exige conta e autorização):

- `terraform plan`/`apply` contra a conta real, a compra da VPS e o `terraform import` de uma VPS existente.
- O post-install script rodando numa VPS real da Hostinger (imagem Ubuntu 24.04 deles) e o `make infra-bootstrap` por SSH.
- `make infra-catalog` contra a API real (formato das respostas conferido só pela documentação).
- Emissão de certificado pelo Let's Encrypt (exige DNS apontando para a VPS).
- O workflow `deploy.yml` contra uma VPS real e o envio do backup para o bucket (`rclone`).
