# Backend: monolito modular com DDD

O backend (`apps/core`) é uma única aplicação Symfony 7.4 LTS sobre Swoole, organizada em módulos que correspondem a **bounded contexts**. O modelo segue o projeto de referência [`sahdoio/guesthub`](https://github.com/sahdoio/guesthub), adaptado de Laravel para Symfony. Ver [ADR 0003](../adr/0003-modular-monolith-ddd.md) e [ADR 0007](../adr/0007-persistencia-orm.md).

## Estrutura

```
apps/core/
├── bin/console
├── config/                      # Configuração Symfony (pacotes, rotas, services)
├── migrations/                  # Doctrine Migrations (Version<timestamp>_<O que faz>.php, via make make-migration)
├── public/index.php             # Entrada: Symfony Runtime → Swoole
├── src/Kernel.php               # Namespace App\ (só o kernel)
├── modules/                     # Namespace Modules\
│   ├── Shared/                  # Shared Kernel
│   │   ├── Domain/              # AggregateRoot, Entity, ValueObject, Identity, DomainEvent, Email, Clock
│   │   ├── Application/         # EventDispatcher, TransactionManager, EventDispatchingHandler, BaseData
│   │   ├── Infrastructure/      # Doctrine (tipos, transação), Messenger, TenantContext, Clock, segurança HTTP transversal
│   │   └── Presentation/        # JsonResponder, ApiException, validação de entrada
│   ├── IAM/                     # Identity and Access Management
│   │   ├── Domain/
│   │   │   ├── User.php, Team.php, Invitation.php     # Agregados
│   │   │   ├── ValueObject/     # UserId, Role, Permission, HashedPassword...
│   │   │   ├── Repository/      # Interfaces
│   │   │   ├── Service/         # Interfaces de serviços de domínio (PasswordHasher, ...)
│   │   │   ├── Event/           # Eventos de domínio
│   │   │   └── Exception/
│   │   ├── Application/
│   │   │   ├── Command/         # RegisterUser.php + RegisterUserHandler.php
│   │   │   └── Query/           # GetMe.php + GetMeHandler.php
│   │   ├── Infrastructure/
│   │   │   ├── Persistence/     # Doctrine*Repository + Doctrine/mapping (XML) + Doctrine/Type
│   │   │   ├── Integration/     # API pública para outros BCs (ACL)
│   │   │   ├── Listeners/       # Reações a eventos (auditoria, e-mails, integração)
│   │   │   ├── Security/        # Autenticador JWT, voters, Google OIDC
│   │   │   └── Services/        # Implementações (hasher, mailer, tokens)
│   │   └── Presentation/Http/   # Actions (um controller invocável por rota) + Presenters
│   └── Store/                   # Lojas (tenant)
└── tests/
    ├── Unit/<Modulo>/           # Domínio e aplicação, sem framework
    ├── Integration/<Modulo>/    # Repositórios com PostgreSQL real
    └── Functional/<Modulo>/     # HTTP ponta a ponta (KernelBrowser)
```

## Camadas

- **Domain**: agregados, entidades, value objects, interfaces de repositório e de serviços, eventos e exceções. **Zero** imports de Symfony/Doctrine.
- **Application**: um par `Comando` + `ComandoHandler` por caso de uso de escrita, `Query` + `QueryHandler` para leitura. Handlers orquestram o domínio dentro de `TransactionManager::run()` e despacham os eventos do agregado (`EventDispatchingHandler`). Retornam ids ou DTOs, nunca entidades para a camada HTTP.
- **Infrastructure**: implementações (repositórios ORM, leituras DBAL, hashing, e-mail, JWT, Google), listeners, integração com outros BCs.
- **Presentation**: actions HTTP finas. Validam entrada, chamam o handler e usam um Presenter para montar a resposta.

## Comunicação entre bounded contexts (Anti-Corruption Layer)

- Um BC **nunca** importa o `Domain` ou o `Application` de outro BC.
- Leitura síncrona: o BC consumidor define uma interface (Gateway) no próprio `Domain`/`Application`; o adapter na `Infrastructure` chama a **Integration API** do BC fornecedor (`Modules\IAM\Infrastructure\Integration\...`).
- Reações: o BC fornecedor publica **eventos de integração** (`Modules\<BC>\Infrastructure\IntegrationEvent\...`); o consumidor escuta em `Infrastructure/Listeners`.
- Fronteiras verificadas pelo **Deptrac** (`apps/core/deptrac.yaml`) na CI.

## Persistência

- **Escrita:** Doctrine ORM, um repositório por agregado (`Doctrine…Repository`). Mapeamento XML na `Infrastructure`; o domínio não conhece o Doctrine. O ORM reconstrói os objetos sem chamar o construtor (sem eventos).
- **Leitura:** listagens, relatórios e dashboards com DBAL nos query handlers.
- Filhos de agregado (ex.: `Member`, `ExternalIdentity`) são entidades próprias sincronizadas pelo repositório, sem `Collection` no domínio.
- Regras de uso do ORM no Swoole: `apps/core/CLAUDE.md`.
- `id BIGSERIAL` interno + `uuid` (v7) externo. Tabelas prefixadas por módulo.

## Multi-tenancy

- A loja (`Store`) é o tenant. Rotas de loja seguem `/api/stores/{storeId}/...`.
- `TenantContext` é preenchido por um listener depois da autenticação, que exige membership ativa (senão **404**).
- Permissões são verificadas com o atributo `#[RequiresPermission(Permission::X)]` na action, avaliado por um Voter.
- Todo repositório de dado de loja recebe `StoreId` explicitamente.

## Cuidados com Swoole (processo persistente)

- Serviços não guardam estado de requisição; os que guardam implementam `Symfony\Contracts\Service\ResetInterface` (`TenantContext`, contexto de auditoria). O kernel chama `reset()` entre requisições.
- O `EntityManager` é limpo (`clear`) entre requisições e recriado se um erro o fechou; o rollback também limpa. A conexão é verificada e reaberta se cair. Regras em `apps/core/CLAUDE.md`.
- Testes funcionais (`LongRunningProcessTest`, `OrmLongRunningTest`) garantem que usuário, tenant e entidades não vazam entre requisições no mesmo kernel.
- Workers são reciclados (`max_request`) e consumidores do Messenger rodam como processos separados.

## Criar um novo caso de uso

1. Domínio: método no agregado que protege a invariante e registra o evento.
2. `Application/Command/FazerAlgo.php` (DTO readonly) e `FazerAlgoHandler.php`.
3. Se precisar de persistência nova: interface em `Domain/Repository`, repositório `Doctrine…Repository` + mapeamento XML (e tipo DBAL para value object novo), migration.
4. Action em `Presentation/Http`, rota por atributo, `#[RequiresPermission]` se for rota de loja.
5. Testes: unitário do domínio, unitário do handler (repositório em memória) e funcional HTTP.
6. Atualizar `docs/api/openapi.yaml`.

A skill `.claude/skills/new-use-case` automatiza esse roteiro para agentes.
