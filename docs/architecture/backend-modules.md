# Backend: monolito modular com DDD

O backend (`apps/core`) é uma única aplicação Symfony, organizada em módulos que correspondem a bounded contexts. Ver [ADR 0003](../adr/0003-modular-monolith-ddd.md).

## Estrutura de pastas (proposta)

```
apps/core/
├── bin/  config/  public/  migrations/  tests/
└── src/
    ├── Kernel.php
    ├── Shared/                    # Shared Kernel: o mínimo comum
    │   ├── Domain/                # ValueObjects base (Uuid, Email, Money), DomainEvent, AggregateRoot
    │   ├── Application/           # Command/Query bus, interfaces transversais
    │   └── Infrastructure/        # Doctrine types, Messenger, clock, tenancy context
    └── Module/
        ├── IAM/                   # Identity and Access Management
        │   ├── Domain/            # Entidades, VOs, eventos, interfaces de repositório
        │   ├── Application/       # Casos de uso (commands, queries, handlers, DTOs)
        │   ├── Infrastructure/    # Doctrine mappings/repos, hashing, e-mail, tokens
        │   ├── Presentation/      # Controllers HTTP, requests/responses, voters
        │   └── Contracts/         # API pública do módulo para outros módulos
        ├── Store/                 # (futuro) Loja, configurações, integrações
        ├── Activate/              # (futuro)
        ├── Intelligence/          # (futuro)
        ├── Club/                  # (futuro)
        └── Billing/               # (futuro) Stripe, franquias, ledger de créditos
```

## Regras de dependência

1. `Domain` não depende de nada fora do próprio módulo além de `Shared/Domain`. Sem Symfony, sem Doctrine (mapeamento em XML/PHP na Infrastructure).
2. `Application` depende de `Domain` do próprio módulo e de `Contracts` de outros módulos.
3. `Infrastructure` e `Presentation` implementam e expõem; podem depender de frameworks.
4. **Um módulo nunca importa classes internas de outro módulo.** A comunicação é via `Contracts` (interfaces/DTOs/queries síncronas) ou via eventos de integração assíncronos.
5. Cada módulo é dono das suas tabelas (prefixo por módulo, ex.: `iam_users`). Sem joins entre tabelas de módulos diferentes.
6. As regras acima são verificadas na CI com **Deptrac**.

## Padrões

- **CQRS leve:** command bus e query bus sobre Symfony Messenger (barramentos síncronos); handlers em `Application`.
- **Eventos de domínio** gravados no agregado e publicados após commit; eventos de integração para outros módulos.
- **Identificadores** UUID v7 gerados no domínio.
- **Tenancy:** um `TenantContext` resolvido por requisição (header/rota/subdomínio) e obrigatório em todo repositório de dados de loja.
- **Testes:** unitários de domínio sem framework; testes de aplicação com repositórios em memória; testes funcionais de HTTP com banco real.

## Atenção com Swoole (processo de longa duração)

- Nenhum estado de requisição em propriedades de serviços; serviços com estado implementam `ResetInterface`.
- `EntityManager` limpo entre requisições e reconexão ao banco quando a conexão cair.
- `TenantContext` e usuário autenticado nunca podem vazar entre requisições: teste específico para isso.
- Workers reciclados por número de requisições/memória; reload no deploy.
- Consumidores do Messenger rodam como processos próprios, não dentro dos workers HTTP.
