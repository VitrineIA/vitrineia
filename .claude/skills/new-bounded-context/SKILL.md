---
name: new-bounded-context
description: Criar um novo bounded context (módulo) no backend apps/core seguindo o modelo DDD do projeto (inspirado no guesthub). Use ao iniciar um domínio novo como Activate, Intelligence, Club ou Billing.
---

# Novo bounded context

Nome em PascalCase, ex.: `Activate`. Prefixo de tabela em snake_case curto, ex.: `activate_`.

1. Criar as pastas:
   ```
   apps/core/modules/<BC>/
   ├── Domain/{ValueObject,Repository,Service,Event,Exception}
   ├── Application/{Command,Query}
   ├── Infrastructure/{Persistence,Integration,IntegrationEvent,Listeners,Services}
   └── Presentation/Http
   ```
2. Registrar o módulo:
   - `config/services.yaml`: bloco `Modules\<BC>\:` com `resource: '../modules/<BC>/'` e exclusões de `Domain/` (entidades e VOs não são services), igual aos módulos existentes.
   - `config/routes.yaml`: importar `../modules/<BC>/Presentation/Http/` com `type: attribute`.
   - `config/packages/doctrine.yaml`: em `orm.mappings`, um bloco `<BC>` (`type: xml`, `is_bundle: false`, `dir: '%kernel.project_dir%/modules/<BC>/Infrastructure/Persistence/Doctrine/mapping'`, `prefix: 'Modules\<BC>\Domain'`). Tipos de value object em `Infrastructure/Persistence/Doctrine/Type`, registrados em `dbal.types`.
3. Deptrac (`apps/core/deptrac.yaml`): adicionar as camadas `<BC>Domain`, `<BC>Application`, `<BC>Infrastructure`, `<BC>Presentation` e as regras (domínio só depende de `SharedDomain`, **sem** `Framework`; as outras camadas incluem `Framework`; nada de outro BC além de `*Integration`).
   Persistência segue o ADR 0007 e as regras "Doctrine ORM no Swoole" de `apps/core/CLAUDE.md`: repositório `Doctrine…Repository` com mapeamento XML, sem associação do ORM com outro BC, filhos sincronizados pelo repositório.
4. Se o BC precisa de dados de outro: criar Gateway (interface) no próprio BC e adapter na Infrastructure chamando a Integration API do outro BC.
5. Documentar o contexto em `docs/architecture/backend-modules.md` (lista de módulos) e, se houver decisão estrutural, um ADR.
6. `make deptrac` e `make test` devem passar.
