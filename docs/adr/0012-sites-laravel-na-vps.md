# ADR 0012: Sites Laravel na mesma VPS da VitrineIA

- **Status:** Aceito
- **Data:** 2026-12-15
- **Spec:** #33

## Contexto
A VPS da Hostinger (ADR 0011) também serve outros sites Laravel que estavam no Forge, fora do produto VitrineIA. O Forge sai de cena, e a mesma VPS precisa servir todos, com PostgreSQL e Redis compartilhados. A lista real de sites fica no `terraform.tfvars`, fora do Git.

## Decisão
- **Uma VPS, um Caddy.** A VitrineIA continua como no ADR 0010 (Swoole + Next.js). Os sites Laravel entram pela variável `laravel_sites` do Terraform: cada um tem um bloco no Caddyfile e um pool PHP-FPM próprio, e pode ter uma fila (`vitrineia-site-queue@<site>`).
- **Duas versões de PHP lado a lado**, pelo mesmo PPA: 8.4 com Swoole para a VitrineIA (versão travada no `composer.json` dela) e 8.5-FPM para os Laravel (que exigem `^8.5`). Cada serviço chama o binário da sua versão, sem depender do `php` padrão do sistema.
- **Isolamento por usuário.** Cada site tem um usuário de sistema e um papel/banco PostgreSQL com o mesmo nome (peer pelo socket, sem senha), além de `.env` e `storage` próprios em `/srv/sites/<site>/shared`.
- **Deploy por release**, como na VitrineIA. `vitrineia-site-deploy` recebe o código (`git archive`), roda composer, build do front, migrations e caches, troca o symlink e confere a resposta; se der 5xx, volta para a release anterior. `make site-deploy` publica a partir de um checkout local; o mesmo comando serve para um workflow de CI no repositório de cada site.

## Consequências
- Os processos (Swoole, Next.js, PHP-FPM, PostgreSQL) dividem 1 vCPU e 4 GB. O PHP-FPM sob demanda não ocupa memória sem tráfego. Se apertar, sobe-se o plano no hPanel.
- Um problema no servidor derruba todos os sites; os backups precisam cobrir todos os bancos (`vitrineia-db-backup` cobre só o da VitrineIA por enquanto).
- O build do front dos sites Laravel roda na VPS (npm). É simples e serve enquanto os builds forem pequenos; se pesar, ele vai para o CI de cada repositório.
