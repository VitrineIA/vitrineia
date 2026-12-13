<div align="center">

<img src="docs/assets/vitrineia-cart.png" width="96" alt="VitrineIA" />

# VitrineIA

**Venda mais para quem já conhece você.**

Inteligência, relacionamento e execução para transformar a base de clientes de um e-commerce em novas vendas.

[![CI](https://github.com/VitrineIA/vitrineia/actions/workflows/ci.yml/badge.svg)](https://github.com/VitrineIA/vitrineia/actions/workflows/ci.yml)
![PHP](https://img.shields.io/badge/PHP-8.4-777BB4?logo=php&logoColor=white)
![Symfony](https://img.shields.io/badge/Symfony-7.4_LTS-000000?logo=symfony&logoColor=white)
![Swoole](https://img.shields.io/badge/runtime-Swoole-1C6EA4)
![Next.js](https://img.shields.io/badge/Next.js-React-000000?logo=nextdotjs&logoColor=white)
![PostgreSQL](https://img.shields.io/badge/PostgreSQL-17-4169E1?logo=postgresql&logoColor=white)

[Site](https://vitrineia.app) · [Project](https://github.com/orgs/VitrineIA/projects/1) · [Arquitetura](docs/architecture/overview.md) · [API](docs/api/openapi.yaml)

</div>

---

## O que é

A VitrineIA é uma plataforma de inteligência comercial para e-commerce, começando por lojas brasileiras na Nuvemshop. São três produtos que compartilham dados e infraestrutura, contratáveis separadamente:

| | Produto | Para que serve |
| --- | --- | --- |
| 🎯 | **Activate** | Encontra oportunidades de recompra e executa campanhas autorizadas pelo WhatsApp. *Primeiro MVP.* |
| 🧠 | **Intelligence** | Explica o desempenho da loja e recomenda decisões, com evidências. |
| 💜 | **Club** | Clube de relacionamento da própria loja: portal, benefícios, eventos e novidades. |

Este repositório é a **v2**: um monorepo com o backend, o frontend e, no futuro, o app mobile.

## Monorepo

```
vitrineia/
├── apps/
│   ├── core/      # API · Symfony 7.4 LTS + Swoole · monolito modular com DDD
│   ├── app/       # Site (landing) e painel do lojista · Next.js + React + Tailwind
│   └── mobile/    # Reservado para um futuro app Expo
├── docs/          # Arquitetura, ADRs, contrato da API e specs
├── infra/         # Produção: Terraform (VPS Hostinger), post-install e systemd
├── .claude/       # Skills e configurações para agentes de código
├── CLAUDE.md      # Regras do projeto para agentes (AGENTS.md aponta para cá)
├── docker-compose.yml
└── Makefile
```

## Começando

Requisitos: **Docker** e **Make**. (Para rodar o front fora do Docker: Node 22+ e pnpm.)

```bash
git clone git@github.com:VitrineIA/vitrineia.git && cd vitrineia
cp .env.example .env
make go
```

| Serviço | URL |
| --- | --- |
| Site (landing) | http://localhost:3000 |
| Painel | http://localhost:3000/painel |
| API (Symfony + Swoole) | http://localhost:8000 · `GET /health` |
| Mailpit (e-mails de dev) | http://localhost:8025 |
| PostgreSQL | `localhost:5432` |

### Comandos principais

```bash
make help          # todos os comandos
make go            # sobe tudo: down → up → setup → migrations → workers
make go-hard       # zera o banco, sobe tudo e roda seed
make test          # testes do backend (argumentos extras são repassados)
make app-test      # testes do front (site e painel)
make lint          # CS-Fixer, PHPStan, Deptrac e lint do front
make sh            # shell no container da API
```

## Arquitetura em 30 segundos

- **Bounded contexts** em `apps/core/modules/<Contexto>` com camadas `Domain` / `Application` / `Infrastructure` / `Presentation`, no modelo do projeto de referência [guesthub](https://github.com/sahdoio/guesthub).
- **Domínio sem framework.** Symfony e Doctrine (ORM com mapeamento XML) vivem só na infraestrutura.
- **Comunicação entre contextos** por Integration APIs e eventos (Anti-Corruption Layer), verificada pelo **Deptrac** na CI.
- **Multi-tenant por loja**, com papéis (Owner, Manager) e permissões granulares.
- **Swoole**: kernel persistente entre requisições, com testes garantindo que usuário e loja não vazam entre requisições.
- **Auth**: e-mail e senha + **Google**, JWT curto e refresh token rotativo em cookie HttpOnly.

Leia mais:

- [Visão geral](docs/architecture/overview.md) · [Módulos do backend](docs/architecture/backend-modules.md) · [Frontend](docs/architecture/frontend.md)
- [ADRs](docs/adr/) · [Spec de IAM](docs/specs/iam.md) · [OpenAPI](docs/api/openapi.yaml)
- [Infraestrutura e deploy](docs/infra/terraform.md)

## Como trabalhamos

1. Toda mudança nasce como **spec** (issue) no [GitHub Project](https://github.com/orgs/VitrineIA/projects/1).
2. Uma branch por spec, PR ligado à issue (`Closes #N`).
3. A CI precisa passar: testes, PHPStan, Deptrac, lint e build do front.
4. Agentes de código seguem o [`CLAUDE.md`](CLAUDE.md) e as skills em [`.claude/skills`](.claude/skills).

## Licença

Proprietário. © VitrineIA. Todos os direitos reservados.
