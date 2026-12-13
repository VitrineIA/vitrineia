# ADR 0006: Persistência com Doctrine DBAL e reconstrução por Reflector

- **Status:** Substituído pelo [ADR 0007](0007-persistencia-orm.md) (escrita com Doctrine ORM). Mantido como histórico.
- **Data:** 2026-12-13

## Contexto
Seguimos o modelo DDD do projeto de referência `sahdoio/guesthub`: domínio sem framework, agregados com invariantes reais e repositórios que não vazam infraestrutura. Rodamos em Swoole (processo persistente).

## Decisão
- Repositórios implementados com **Doctrine DBAL** (SQL explícito), sem ORM.
- Agregados são reconstruídos a partir do banco por **Reflectors** (`ReflectionClass::newInstanceWithoutConstructor`), como no guesthub, para não disparar construtores nem eventos.
- Tabelas com `id BIGSERIAL` para joins/índices e `uuid` (UUID v7) como identidade externa; o domínio só vê UUIDs.
- Cada módulo é dono das suas tabelas, prefixadas (`iam_`, `store_`). Sem joins entre módulos.
- Migrations com Doctrine Migrations, em `migrations/` (raiz do core), nomeadas por módulo.

## Consequências
- Sem identity map/EntityManager: nenhum estado de unit of work sobrevivendo entre requisições no Swoole.
- Mais SQL escrito à mão, compensado por repositórios pequenos e testes de integração com PostgreSQL real.
