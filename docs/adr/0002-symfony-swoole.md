# ADR 0002: Symfony rodando sobre Swoole

- **Status:** Aceito
- **Data:** 2026-12-12
- **Substitui:** a decisão de FrankenPHP Worker Mode registrada no Notion em 2026-12-10

## Contexto
Queremos o ecossistema Symfony (Security, Messenger, Doctrine) com a performance de um runtime de processo persistente, hospedado em uma VPS.

## Decisão
Backend em **Symfony 7.4 LTS** (suporte até 2029) com PHP 8.4, servido por Swoole por meio do componente Symfony Runtime (pacote de runtime Swoole a escolher no setup, ex. `runtime/swoole`), em container Docker.

## Consequências
- O kernel fica em memória entre requisições: ganho de latência, mas risco de vazamento de estado (usuário, tenant, EntityManager). Exige disciplina com `ResetInterface` e testes de isolamento.
- Extensão Swoole/OpenSwoole precisa estar na imagem; compatibilidade de bibliotecas com corrotinas deve ser verificada (inicialmente sem corrotinas em código de domínio).
- Workers do Messenger continuam sendo processos separados.
- Escolha entre Swoole e OpenSwoole e versão do pacote de runtime ficam para a spec de bootstrap do backend.
