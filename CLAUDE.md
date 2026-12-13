# VitrineIA: regras para agentes

Monorepo da VitrineIA v2, plataforma de inteligência comercial para e-commerce (produtos Activate, Intelligence e Club). Leia este arquivo inteiro antes de mudar qualquer coisa. Detalhes ficam em `docs/`; aqui estão as regras que não podem ser quebradas.

## Mapa

| Caminho | O que é | Regras locais |
| --- | --- | --- |
| `apps/core` | API Symfony 7.4 LTS + Swoole, PHP 8.4, monolito modular DDD | `apps/core/CLAUDE.md` |
| `apps/app` | Painel Next.js (App Router) + React + Tailwind | `apps/app/CLAUDE.md` |
| `apps/mobile` | Reservado (Expo). Não criar nada aqui sem spec. | |
| `docs/architecture` | Visão geral, módulos do backend, frontend | |
| `docs/adr` | Decisões. Nova decisão estrutural = novo ADR numerado | |
| `docs/api/openapi.yaml` | Contrato da API. **Fonte da verdade entre back e front** | |
| `docs/specs` | Specs longas (ex.: IAM) | |

## Comandos

Tudo roda em Docker via `make` (veja `make help`):

- `make go` sobe o ambiente; `make go-hard` zera o banco e roda seed.
- `make test [filtro]`, `make lint`, `make stan`, `make deptrac`, `make cs-fix`.
- `make app-test`, `make app-lint`, `make app-build` para o front.
- `make console <comando>` executa `bin/console` no container.

Nunca rode `composer`/`php` direto na máquina: use o container (`make sh` ou `make console`).

## Regras de arquitetura (backend)

1. Bounded contexts em `apps/core/modules/<BC>/{Domain,Application,Infrastructure,Presentation}`, namespace `Modules\<BC>\...`.
2. `Domain` não importa Symfony, Doctrine nem nada fora de `Modules\Shared\Domain` (o Deptrac verifica, camada `Framework`).
3. Um BC nunca importa `Domain`/`Application` de outro BC. Use a Integration API (`Infrastructure/Integration`) ou eventos de integração. O Deptrac quebra a CI se isso acontecer.
4. Caso de uso = `Application/Command/X.php` + `XHandler.php` (ou `Query/`). Handler roda em `TransactionManager::run()` e despacha eventos do agregado.
5. Persistência (ADR 0007): **escrita** com Doctrine ORM (repositórios `Doctrine…Repository`, mapeamento XML na `Infrastructure`, domínio sem Doctrine); **leitura** (listas, relatórios) com DBAL. Tabelas prefixadas pelo módulo. Siga as regras do ORM no Swoole em `apps/core/CLAUDE.md`; resumo:
   - Salve (`save()`) todo agregado que você alterou e não altere o que não vai salvar: o `flush` grava tudo que estiver sujo.
   - Nunca guarde entidade em propriedade de serviço; guarde o ID.
   - Erro no `flush` fecha o `EntityManager`: deixe a exceção subir, não continue usando repositórios na mesma requisição.
   - Escreveu SQL direto numa tabela do ORM? `$em->clear()` logo depois.
6. Rota de loja: `/api/stores/{storeId}/...` + `#[RequiresPermission(Permission::X)]`. Checar **permissões**, nunca nomes de papéis.
7. **Swoole**: nenhum estado de requisição em propriedade de serviço. Se for inevitável, implemente `ResetInterface`.
8. IA propõe, backend autoriza: regras de consentimento, limites e permissões são determinísticas e ficam no backend.

## Regras de frontend

- Consumir a API só pelo cliente em `apps/app/src/lib/api`. Tipos seguem `docs/api/openapi.yaml`.
- Access token em memória, nunca em `localStorage`. Refresh via cookie HttpOnly (ADR 0005).
- Identidade visual: dark-first, roxo `#28233E` e laranja `#F59E0B` (tokens em `apps/app/src/app/globals.css`).
- Esconder ações sem permissão é conveniência; a autoridade é sempre o backend.

## Fluxo de trabalho

1. Toda mudança parte de uma issue de spec no GitHub Project VitrineIA v2. Se não existir, crie a spec antes (template `.github/ISSUE_TEMPLATE/spec.yml`).
2. Branch a partir de `main` (`feat/…`, `fix/…`, `chore/…`, `docs/…`), commits no formato Conventional Commits em português ou inglês.
3. Testes obrigatórios: unitário de domínio para cada invariante, funcional HTTP para cada endpoint, componente/página no front.
4. Mudou a API? Atualize `docs/api/openapi.yaml` no mesmo PR.
5. Mudou uma decisão? Novo ADR.
6. PR com `Closes #N`, checklist do template e CI verde.

## Skills do projeto

- `.claude/skills/implement-spec`: da issue ao PR.
- `.claude/skills/new-bounded-context`: criar um módulo novo.
- `.claude/skills/new-use-case`: criar um comando ou query com teste e endpoint.
- `.claude/skills/frontend-page`: criar uma página do painel seguindo o design system.

## Não faça

- Não comite `.env`, chaves, tokens ou credenciais do Google/Stripe.
- Não altere migrations já mergeadas: crie uma nova.
- Não use `localStorage` para tokens nem `dangerouslySetInnerHTML` com dado do usuário.
- Não prometa resultado financeiro em textos do produto ("receita atribuída" não é "receita incremental").
