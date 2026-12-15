# Variables
DC=docker compose --file docker-compose.yml --env-file ./.env
CORE=$(DC) exec core
CORE_RUN=$(DC) run --rm --no-deps core
APP=$(DC) exec app
TF=terraform -chdir=infra/terraform
ARGS=$(filter-out $@,$(MAKECMDGOALS))
# Processos do paratest (make grum e make paratest); cada um usa o banco vitrineia_test<N>.
TEST_PROCESSES?=4

.PHONY: help go go-hard up setup env down restart sh logs log clear grum hooks test paratest test-coverage stan deptrac cs cs-fix lint db-migrate db-seed db-rollback db-reset db-test messenger console make-migration app-sh app-install app-dev app-lint app-typecheck app-test app-build ps infra-catalog infra-init infra-check infra-import infra-plan infra-apply infra-output infra-env infra-bootstrap infra-sync-host site-deploy infra-ssh infra-status

help:
	@echo ""
	@echo "VitrineIA - Available Commands"
	@echo "=============================="
	@echo ""
	@echo "Setup & Run:"
	@echo "  make go            Start environment (down, up, setup, migrate, messenger)"
	@echo "  make go-hard       Full reset (removes database volume, migrates and seeds)"
	@echo "  make up            Start docker containers"
	@echo "  make down          Stop docker containers"
	@echo "  make restart       Restart the API (reloads Swoole workers)"
	@echo "  make setup         Install dependencies (composer + pnpm)"
	@echo "  make ps            List containers"
	@echo ""
	@echo "Development:"
	@echo "  make sh            Open shell in the API container"
	@echo "  make logs          Follow docker logs"
	@echo "  make log           Follow Symfony logs"
	@echo "  make messenger     Start Messenger consumers"
	@echo "  make clear         Clear Symfony cache"
	@echo "  make console <cmd> Run bin/console <cmd>"
	@echo ""
	@echo "Quality:"
	@echo "  make lint          CS check, PHPStan, Deptrac and frontend lint"
	@echo "  make stan          PHPStan"
	@echo "  make deptrac       Bounded context boundaries"
	@echo "  make cs-fix        Fix PHP code style"
	@echo ""
	@echo "Testing:"
	@echo "  make test [filter]     Run backend tests"
	@echo "  make paratest          Run backend tests in parallel"
	@echo "  make grum              Pre-commit checks: CS Fixer, PHPStan, Deptrac, parallel tests (GrumPHP)"
	@echo "  make hooks             Enable the versioned git hooks (.githooks)"
	@echo "  make test-coverage     Generate HTML coverage report"
	@echo "  make app-test          Run frontend tests"
	@echo ""
	@echo "Database:"
	@echo "  make db-migrate      Run migrations"
	@echo "  make db-seed         Run seeders (dev data)"
	@echo "  make db-rollback     Rollback last migration"
	@echo "  make db-reset        Drop, migrate and seed"
	@echo "  make db-test         Prepare test database"
	@echo ""
	@echo "Frontend (apps/app):"
	@echo "  make app-sh          Shell in the Next.js container"
	@echo "  make app-install     pnpm install"
	@echo "  make app-lint        ESLint"
	@echo "  make app-typecheck   TypeScript"
	@echo "  make app-build       Production build"
	@echo ""
	@echo "Infra (infra/, roda na sua máquina; veja docs/infra/terraform.md):"
	@echo "  make infra-catalog   planos, data centers, sistemas e VPS da conta Hostinger"
	@echo "  make infra-init      terraform init"
	@echo "  make infra-check     fmt -check + validate"
	@echo "  make infra-import VPS_ID=N  adota uma VPS que já existe (sem compra)"
	@echo "  make infra-plan      terraform plan (salva em infra/terraform/tfplan)"
	@echo "  make infra-apply     aplica o tfplan revisado (cria/altera recursos pagos)"
	@echo "  make infra-output    IP, DNS e variáveis para o GitHub"
	@echo "  make infra-bootstrap prepara uma VPS importada (por SSH, como root)"
	@echo "  make site-deploy SITE=x REPO=dir  publica um site Laravel (laravel_sites)"
	@echo "  make infra-env       envia infra/env/*.env para /etc/vitrineia na VPS"
	@echo "  make infra-sync-host reaplica infra/host na VPS sem recriá-la"
	@echo "  make infra-ssh       SSH como admin"
	@echo "  make infra-status    releases, serviços, health e backups"
	@echo ""
	@echo "Generators:"
	@echo "  make make-migration <Name>  Create an empty migration (e.g. CreateActivateTables)"
	@echo ""

%:
	@:

go:
	make hooks
	make env
	make down
	make up
	sleep 3
	make setup
	make db-migrate
	make db-test
	make restart
	make messenger

go-hard:
	make env
	make down
	docker volume rm -f vitrineia-db-volume
	make up
	sleep 3
	make setup
	make db-migrate
	make db-seed
	make db-test
	make restart
	make messenger

env:
	@test -f .env || cp .env.example .env

up:
	$(DC) up -d --build

setup:
	$(CORE) composer install
	$(APP) pnpm install

down:
	$(DC) --profile workers down --remove-orphans

restart:
	$(DC) restart core

ps:
	$(DC) ps

sh:
	$(CORE) sh

logs:
	$(DC) logs -f --tail=10

log:
	$(CORE) sh -c 'tail -n 0 -f var/log/*.log'

clear:
	$(CORE) bin/console cache:clear

console:
	$(CORE) bin/console $(ARGS)

messenger:
	$(DC) --profile workers up -d messenger

# Quality
grum: ## Checagens do pre-commit: CS Fixer, PHPStan, Deptrac e testes em paralelo (GrumPHP)
	@$(DC) ps --status running --services | grep -qx core || { echo "Container core parado: rode make up (ou git commit --no-verify para pular)."; exit 1; }
	@$(MAKE) --no-print-directory db-test
	@# O GrumPHP lê a lista de arquivos do Git (caminhos apps/core/...): recria a estrutura
	@# do monorepo com links, já que o container só monta apps/core e o .git (só leitura).
	$(DC) exec -T -e APP_ENV=test \
		-e GRUMPHP_GIT_WORKING_DIR=/tmp/monorepo -e GRUMPHP_GIT_REPOSITORY_DIR=/var/www/.git -e GRUMPHP_PROJECT_DIR=/tmp/monorepo/apps/core \
		-e GIT_CONFIG_COUNT=1 -e GIT_CONFIG_KEY_0=safe.directory -e GIT_CONFIG_VALUE_0='*' \
		core sh -c 'mkdir -p /tmp/monorepo/apps && ln -sfn /var/www/core /tmp/monorepo/apps/core && ln -sfn /var/www/.git /tmp/monorepo/.git && vendor/bin/grumphp run --no-interaction < /dev/null'

hooks: ## Ativa os hooks versionados (.githooks): o pre-commit roda make grum
	git config core.hooksPath .githooks
	@echo "Hooks ativos: .githooks/pre-commit"

stan:
	$(CORE) vendor/bin/phpstan analyse --memory-limit=1G

deptrac:
	$(CORE) vendor/bin/deptrac analyse --no-progress

cs:
	$(CORE) vendor/bin/php-cs-fixer fix --dry-run --diff

cs-fix:
	$(CORE) vendor/bin/php-cs-fixer fix

lint:
	make cs
	make stan
	make deptrac
	make app-lint

# Testing
test:
	$(DC) exec -e APP_ENV=test core vendor/bin/phpunit $(if $(ARGS),--filter $(ARGS),)

paratest:
	$(DC) exec -e APP_ENV=test core vendor/bin/paratest --processes=$(TEST_PROCESSES) $(ARGS)

test-coverage:
	$(DC) exec -e APP_ENV=test -e XDEBUG_MODE=coverage core php -d zend_extension=xdebug vendor/bin/phpunit --coverage-html=coverage $(ARGS)

# Database
db-migrate:
	$(CORE) bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration

db-seed:
	$(CORE) bin/console app:seed

db-rollback:
	$(CORE) bin/console doctrine:migrations:migrate prev --no-interaction

db-reset:
	$(CORE) bin/console doctrine:database:drop --force --if-exists
	$(CORE) bin/console doctrine:database:create
	make db-migrate
	make db-seed

db-test: ## Prepara o banco de teste e os bancos dos processos paralelos (paratest)
	@for token in "" $(shell seq 1 $(TEST_PROCESSES)); do \
		$(DC) exec -T -e APP_ENV=test -e TEST_TOKEN=$$token core bin/console doctrine:database:create --if-not-exists --quiet && \
		$(DC) exec -T -e APP_ENV=test -e TEST_TOKEN=$$token core bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration --quiet || exit 1; \
	done

# Frontend
app-sh:
	$(APP) sh

app-install:
	$(APP) pnpm install

app-dev:
	$(DC) up -d app

app-lint:
	$(APP) pnpm lint

app-typecheck:
	$(APP) pnpm typecheck

app-test:
	$(APP) pnpm test

app-build:
	$(APP) pnpm build

# Generators
make-migration:
	@echo "$(ARGS)" | grep -Eq '^[A-Z][A-Za-z0-9]+$$' || { echo "Uso: make make-migration CreateActivateTables (nome em PascalCase dizendo o que a migration faz)"; exit 1; }
	@generated=$$($(DC) exec -T core bin/console doctrine:migrations:generate --no-ansi | grep -Eo 'Version[0-9]+' | head -1); \
	test -n "$$generated" || { echo "doctrine:migrations:generate não informou o arquivo"; exit 1; }; \
	named="$${generated}_$(ARGS)"; \
	mv "apps/core/migrations/$$generated.php" "apps/core/migrations/$$named.php"; \
	perl -pi -e "s/class $$generated /class $$named /" "apps/core/migrations/$$named.php"; \
	echo "Criada: apps/core/migrations/$$named.php"

# Infra (Terraform roda na máquina do operador; token em HOSTINGER_API_TOKEN)
infra-catalog:
	infra/scripts/catalog.sh

infra-init:
	$(TF) init

infra-check:
	$(TF) fmt -check -recursive
	$(TF) validate

infra-import:
	@test -n "$(VPS_ID)" || { echo "Uso: make infra-import VPS_ID=123456 (ids em make infra-catalog)"; exit 1; }
	$(TF) import hostinger_vps.main $(VPS_ID)

infra-plan:
	$(TF) plan -out=tfplan

infra-apply:
	$(TF) apply tfplan

infra-output:
	$(TF) output

infra-bootstrap:
	infra/scripts/bootstrap.sh

site-deploy:
	@test -n "$(SITE)" -a -n "$(REPO)" || { echo "Uso: make site-deploy SITE=meusite REPO=../meusite [BRANCH=main]"; exit 1; }
	infra/scripts/site-deploy.sh $(SITE) $(REPO) $(or $(BRANCH),main)

infra-env:
	infra/scripts/push-env.sh

infra-sync-host:
	infra/scripts/sync-host.sh

infra-ssh:
	ssh admin@$$($(TF) output -raw server_ip)

infra-status:
	ssh admin@$$($(TF) output -raw server_ip) sudo vitrineia-status
