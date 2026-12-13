# ADR 0003: Monolito modular com bounded contexts (DDD)

- **Status:** Aceito
- **Data:** 2026-12-12

## Contexto
O produto tem domínios distintos (IAM, Loja, Activate, Intelligence, Club, Billing) que compartilham dados e infraestrutura, mas evoluem em ritmos diferentes. A equipe é pequena: microserviços seriam custo operacional sem retorno agora.

## Decisão
Uma aplicação Symfony, com um módulo por bounded context em `src/Module/<Contexto>`, camadas Domain / Application / Infrastructure / Presentation e comunicação entre módulos apenas por `Contracts` ou eventos. Fronteiras verificadas com Deptrac na CI. Detalhes em [backend-modules.md](../architecture/backend-modules.md).

## Consequências
- Deploy único e transações locais simples.
- Possibilidade de extrair um módulo como serviço no futuro, se necessário.
- Mais cerimônia por feature (camadas, mapeamentos), compensada por convenções e geradores documentados para agentes.
