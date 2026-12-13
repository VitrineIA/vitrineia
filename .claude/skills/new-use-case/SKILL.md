---
name: new-use-case
description: Criar um caso de uso (comando ou query) em um bounded context do backend, com domínio, handler, persistência, endpoint HTTP, testes e contrato OpenAPI. Use para qualquer nova operação da API.
---

# Novo caso de uso

Referência viva: `modules/IAM/Application/Command/RegisterUser*.php` e `modules/IAM/Presentation/Http/RegisterAction.php`.

1. **Domínio** (`Domain/`): método no agregado que valida a invariante, muda o estado e chama `recordEvent(new AlgoAconteceu(...))`. Exceções de domínio estendem `Modules\Shared\Domain\DomainException` com um `errorCode()` estável (vira `error.code` na API).
2. **Comando** (`Application/Command/FazerAlgo.php`): `final readonly class` só com dados primitivos.
3. **Handler** (`FazerAlgoHandler.php`): estende `EventDispatchingHandler`, recebe repositórios/serviços por interface, executa dentro de `$this->transaction->run(fn () => ...)`, salva, chama `$this->dispatchEvents($agregado)` e retorna id/DTO.
4. **Persistência** (ADR 0007): método no repositório (interface no Domain, implementação `Doctrine…Repository` na Infrastructure, com ORM). Campo novo = mapeamento em `Infrastructure/Persistence/Doctrine/mapping/*.orm.xml` (+ tipo em `Doctrine/Type` se for value object). Query de leitura/listagem = DBAL no query handler. Se mudar schema, `make make-migration CreateXxxTables` (nome em PascalCase dizendo o que ela faz: `AddPhoneToIamUsers`, `CreateActivateTables`) e escreva SQL explícito. **Antes de terminar, confira as 12 regras "Doctrine ORM no Swoole" em `apps/core/CLAUDE.md`**: em especial, salve todo agregado que alterou, não guarde entidade em propriedade de serviço e não capture erro de `flush` para continuar.
5. **HTTP** (`Presentation/Http/FazerAlgoAction.php`): controller invocável com `#[Route]`, entrada validada por `InputValidator`, `#[RequiresPermission]` se for rota de loja, resposta via `JsonResponder`.
6. **Testes**:
   - `tests/Unit/<BC>/Domain/...` para cada regra do agregado (sem kernel).
   - `tests/Unit/<BC>/Application/...` com repositórios em memória (`tests/Support/InMemory…`).
   - `tests/Functional/<BC>/...` com `ApiTestCase` cobrindo sucesso, validação, permissão e tenant cruzado.
7. **Contrato**: atualizar `docs/api/openapi.yaml`.
8. Nomes por extenso (`$entityManager`, `$exception`, `$member`), regra "Nomes" do `CLAUDE.md` da raiz: o `make stan` reprova abreviações.
9. `make test && make lint`.
