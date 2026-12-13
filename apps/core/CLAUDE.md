# apps/core: regras locais do backend

API Symfony 7.4 LTS rodando no Swoole (Symfony Runtime), PHP 8.4, PostgreSQL 17, Doctrine ORM na escrita e DBAL na leitura (ADR 0007).
Leia também o `CLAUDE.md` da raiz e `docs/architecture/backend-modules.md`.

## Estrutura

```
modules/
  Shared/   Shared Kernel: Identity, AggregateRoot, DomainEvent, buses, TransactionManager, JsonResponder, ConnectionGuard
  IAM/      usuários, sessões (JWT + refresh rotativo), Google OIDC, equipes, convites, permissões, auditoria
  Store/    a loja (tenant). Cria a loja; o IAM reage ao evento de integração e cria a equipe com o Owner
src/        Kernel e comandos que orquestram vários módulos (ex.: app:seed)
tests/      Unit (domínio, sem banco) e Functional (HTTP de ponta a ponta, banco de teste)
```

Cada módulo: `Domain` (puro PHP) → `Application` (Command/Query + Handler, Port, View) → `Infrastructure`
(repositórios ORM, leituras DBAL, serviços, listeners, Integration API) → `Presentation/Http` (uma action invocável por endpoint).

## Receita de um caso de uso

1. `Application/Command/Faz.php` (DTO readonly) + `FazHandler.php` (`implements CommandHandler`, método `handle`).
2. Handler: `$this->transaction->run(fn () => ...)`, salva o agregado e chama `$this->dispatchEvents($agregado)`.
3. Action em `Presentation/Http/...Action.php` com `#[Route]`, valida com `InputValidator` e chama o `CommandBus`.
4. Rota de loja: `/api/stores/{storeId}/...` + `#[RequiresPermission('perm')]`. O `StoreAccessListener` devolve 404
   para quem não é membro e 403 sem a permissão. A regra fina (ex.: Manager só remove Manager) fica no agregado.
5. Erros de negócio: `IamException`/`StoreException` com `errorCode()` e `ErrorKind`; viram `{"error":{code,message}}`.
6. Teste unitário do invariante + teste funcional do endpoint + `docs/api/openapi.yaml` atualizado.

## Swoole

- O container vive entre requisições. Serviço com estado de requisição implementa `ResetInterface`.
- `ConnectionGuard` desfaz transação esquecida e reconecta se o PostgreSQL derrubou a conexão.
- `tests/Functional/Runtime/LongRunningProcessTest` roda várias requisições no mesmo kernel: mantenha verde.
- Em dev cada worker atende 1 requisição (`max_request=1`), então mudanças valem sem reiniciar.

## Doctrine ORM no Swoole (regras)

O worker do Swoole atende muitas requisições com o mesmo `EntityManager`. O registry do DoctrineBundle (tag `kernel.reset`)
faz `clear()` entre requisições e recria o `EntityManager` se ele ficou fechado. Isso só protege quem segue estas regras:

1. **Domínio sem Doctrine.** Mapeamento em XML em `modules/<BC>/Infrastructure/Persistence/Doctrine/mapping/<Classe>.orm.xml`
   (subnamespace vira prefixo: `ValueObject.ExternalIdentity.orm.xml`). Value object novo = tipo DBAL em `…/Doctrine/Type`
   registrado em `config/packages/doctrine.yaml`. Nada de atributos `#[ORM\…]` nem `Collection` no `Domain` (o Deptrac barra).
2. **ORM só na escrita.** Repositório de agregado usa o ORM. Listagem, relatório e dashboard usam DBAL no query handler.
3. **`save()` = `persist` + `flush`, sempre dentro de `TransactionManager::run()`.** O `flush` grava *todas* as entidades
   sujas, não só a do repositório: não altere um agregado que você não vai salvar no mesmo caso de uso.
4. **Nunca guarde entidade em propriedade de serviço** (cache, "usuário atual", memo). Depois do `clear()` ela fica
   desconectada e velha. Guarde o ID e busque de novo. Vale também para `static`.
5. **Erro no `flush` fecha o `EntityManager`.** Não capture a exceção para seguir usando repositórios na mesma requisição:
   deixe subir (vira resposta de erro). A próxima requisição recebe um `EntityManager` novo. Injete sempre
   `EntityManagerInterface` (serviço que o registry reinicia), nunca guarde o resultado de `getRepository()` em cache estático.
6. **Rollback limpa a memória.** O `DoctrineTransactionManager` faz `clear()` no rollback; não reaproveite objetos carregados
   antes da falha.
7. **SQL de escrita em tabela do ORM: evite.** Se for inevitável (seed, teste, correção de dado), chame `$entityManager->clear()` logo
   depois no mesmo processo, senão o identity map devolve a versão antiga (exemplo em `src/Command/SeedCommand.php`).
8. **Datas:** tipo `utc_datetime` (UTC, com microssegundos). Nunca `datetimetz_immutable`, que perde os microssegundos.
9. **Parâmetros:** em `IN` passe as strings (`$id->value`); em parâmetro único passe o value object com o tipo explícito
   (`setParameter('store', $storeId, StoreIdType::NAME)`).
10. **Filhos de um agregado** (sem associação do ORM): o repositório sincroniza. Pai antes dos filhos (FK) e remoções antes
    das inclusões, em `flush` separados. Modelos: `DoctrineUserRepository` e `DoctrineTeamRepository`.
11. **Identidade é o `uuid`** (sem gerador). A PK física `id BIGSERIAL` não é mapeada; para ordenar por ela use query nativa
    com `ResultSetMappingBuilder` (exemplo em `DoctrineTeamRepository::findByStore`).
12. **Testes:** `tests/Functional/Runtime/OrmLongRunningTest` precisa ficar verde. Agregado com particularidade nova
    (coleção filha, tipo novo) ganha um caso ali.

## Comandos

`make test [filtro]`, `make stan`, `make deptrac`, `make cs-fix`, `make console <cmd>`, `make db-reset`,
`make make-migration CreateActivateTables` (migration nova com nome descritivo; o nome da classe é a versão gravada no banco).
Credenciais de dev (após `make go-hard`): `owner@vitrineia.test` / `vitrineia123` e `manager@vitrineia.test` / `vitrineia123`.
