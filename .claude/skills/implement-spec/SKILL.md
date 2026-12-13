---
name: implement-spec
description: Implementar uma spec (issue) do GitHub Project VitrineIA v2 de ponta a ponta, da leitura da issue ao PR com CI verde. Use quando pedirem para implementar uma issue/spec pelo número.
---

# Implementar spec

1. **Ler** a issue: `gh issue view <N> --repo VitrineIA/vitrineia`. Ler também os docs citados (`docs/specs`, `docs/adr`, `docs/api/openapi.yaml`).
2. **Branch**: use a branch ligada à issue se existir (`gh issue develop --list <N>`); senão crie a partir de `main`. Atualize com `main` antes de começar.
3. **Plano**: liste os critérios de aceite da issue e mapeie cada um para código + teste.
4. **Implementar** seguindo `CLAUDE.md` e, no backend, a skill `new-use-case`. Um commit por passo coerente.
5. **Verificar**: `make test`, `make lint` (backend) e `make app-lint app-test app-build` (front) passando.
6. **Contrato**: se a API mudou, atualize `docs/api/openapi.yaml`.
7. **PR**: `gh pr create` com `Closes #<N>`, preenchendo o template (o que mudou, como testar, checklist). Marque na issue os critérios de aceite atendidos.
8. **Project**: o item da issue vai para "In Progress" ao abrir o PR e "Done" ao mergear.

Nunca marque um critério como feito sem um teste ou verificação que o comprove.
