# ADR 0007: Escrita com Doctrine ORM (domínio puro, mapeamento XML) e leitura com DBAL

- **Status:** Aceito (substitui o [ADR 0006](0006-persistencia-dbal.md))
- **Data:** 2026-12-13
- **Spec:** #21

## Contexto
O ADR 0006 escolheu DBAL com SQL à mão para fugir do estado do `EntityManager` no Swoole (processo persistente).
O time prefere os repositórios do ORM: menos SQL repetido, mudança detectada automaticamente e um caminho que
todo mundo que trabalha com Symfony conhece. O risco no Swoole é real, mas é conhecido e controlável:
o identity map e a unit of work precisam ser limpos entre requisições, e um `EntityManager` fechado por erro precisa ser trocado.

Custo de performance medido para o nosso perfil (salvar ou carregar poucos agregados por requisição): desprezível.
Metadados e proxies ficam em memória por worker; `clear()` só esvazia arrays. O ORM só pesa em listas grandes,
que não passam por ele (ver Decisão).

## Decisão
- **Escrita (agregados) com Doctrine ORM 3.** Repositórios `Doctrine…Repository` na `Infrastructure`.
- **Domínio continua PHP puro.** Mapeamento em XML em `modules/<BC>/Infrastructure/Persistence/Doctrine/mapping`.
  Value objects viram tipos DBAL próprios em `…/Persistence/Doctrine/Type` (`store_id`, `user_id`, `email`, `utc_datetime`…).
  Sem `Collection` do Doctrine no domínio: filhos de um agregado (Members, ExternalIdentities) são entidades próprias,
  carregadas e sincronizadas pelo repositório.
- **Leitura (listagens, relatórios, dashboards) com DBAL** nos query handlers, como já é hoje. CQRS simples.
- **Sem associações do ORM entre módulos** e sem lazy loading entre agregados: referência por ID.
- **Limpeza no Swoole:** o registry do DoctrineBundle tem a tag `kernel.reset`. Entre requisições ele faz `clear()`
  no `EntityManager` aberto e recria o que estiver fechado. O `DoctrineTransactionManager` também faz `clear()` no rollback.
  O `ConnectionGuard` continua cuidando de transação esquecida e de conexão caída.
- **Testes de processo longo** (`tests/Functional/Runtime/OrmLongRunningTest`) travam esse comportamento.
- Schema continua nas migrations escritas à mão; o SQL das migrations existentes não mudou (só ganharam um nome descritivo no arquivo, ex.: `Version20261213000200_CreateIamTables`). A PK física `id BIGSERIAL`
  não é mapeada: a identidade do ORM é o `uuid`.

## Regras de uso
Ficam em `apps/core/CLAUDE.md` (seção "Doctrine ORM no Swoole") para humanos e agentes. Resumo: salvar sempre o que
mudou, nunca guardar entidade em propriedade de serviço, não continuar depois de erro no flush, `clear()` depois de
escrita SQL em tabela do ORM, `utc_datetime` para datas.

## Consequências
- Menos SQL de escrita; mudança de estado detectada pelo ORM.
- `flush()` grava **todas** as entidades sujas, não só a do repositório: alterar um agregado sem salvá-lo é bug.
- Coleções filhas exigem código de sincronização no repositório (remoções antes das inclusões, pai antes dos filhos).
- O worker do Messenger também é processo longo: o DoctrineBundle limpa o `EntityManager` depois de cada mensagem.
