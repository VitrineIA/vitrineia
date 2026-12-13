# Spec: IAM (Identity and Access Management)

- **Módulo:** `src/Module/IAM`
- **Status:** Rascunho para revisão
- **Issues:** ver o GitHub Project, label `iam`

## Objetivo

Autenticar as pessoas que usam a VitrineIA e controlar o que cada uma pode fazer em cada loja, com um modelo de papéis (roles) e permissões que sirva a todos os produtos (Activate, Intelligence, Club).

## Atores

| Ator | Quem é | Onde atua |
| --- | --- | --- |
| **Lojista (Owner)** | Quem criou a loja na VitrineIA ou recebeu a propriedade | Painel da loja |
| **Membro da equipe** | Pessoa convidada pelo lojista para administrar a loja | Painel da loja, conforme o papel |
| **Cliente final (consumidor)** | Cliente da loja, ex.: membro do Club | Portal da loja (fora do primeiro corte, ver abaixo) |
| **Admin da plataforma** | Equipe VitrineIA | Backoffice interno (futuro) |

## Modelo de domínio

```
User (identidade global)
  ├── id, email (único), name, passwordHash, emailVerifiedAt, status
  └── 1..n Membership
Membership (vínculo usuário ↔ loja)
  ├── userId, storeId, role, status (invited | active | suspended), invitedBy
Store (tenant)  ← dono do ciclo de vida é o módulo Store; IAM guarda apenas a referência
Role → conjunto de Permissions (definido em código, versionado)
Invitation
  ├── storeId, email, role, token (hash), expiresAt, status
```

- Um usuário pode pertencer a várias lojas, com um papel diferente em cada uma.
- O papel vive na **Membership**, não no usuário.
- Toda loja tem **pelo menos um Owner** ativo (invariante).

## Papéis iniciais

| Permissão | Owner | Manager |
| --- | :-: | :-: |
| Ver e operar produtos contratados (campanhas, análises, club) | ✅ | ✅ |
| Configurar integrações e políticas de autonomia | ✅ | ✅ |
| Convidar e remover membros | ✅ | ✅ (apenas Managers) |
| Alterar papéis de membros | ✅ | ❌ |
| Convidar outro Owner | ✅ | ❌ |
| Gerenciar cobrança, planos e créditos | ✅ | ❌ |
| Transferir propriedade / excluir a loja | ✅ | ❌ |

- Um Owner pode promover outra pessoa a Owner (mesma força de perfil). O último Owner não pode sair nem ser rebaixado.
- Papéis são mapeados para **permissões granulares** (ex.: `campaign.execute`, `billing.manage`, `member.invite`). O código verifica permissões, nunca nomes de papéis. Isso permite adicionar papéis (ex.: Operador, Leitura) ou papéis customizados depois sem reescrever as checagens.

## Autenticação do lojista e da equipe

- Cadastro com e-mail e senha, verificação de e-mail obrigatória antes de conectar loja.
- Login, logout, recuperação de senha por e-mail com token de uso único e expiração curta.
- Hash de senha com o hasher nativo do Symfony (argon2id/bcrypt automático).
- Rate limiting em login, cadastro e recuperação (Symfony RateLimiter).
- **Sessão (proposta, a confirmar na spec técnica):** access token curto (JWT) + refresh token rotativo em cookie HttpOnly/Secure/SameSite, com API e app em subdomínios de `vitrineia.app`. Alternativa: sessão stateful por cookie. Decisão registrada em ADR antes da implementação.
- Fora do primeiro corte: outros provedores sociais (Apple, Microsoft), 2FA, SSO. O modelo não deve impedir adicioná-los.

## Login com Google (prioridade)

Entrar com Google faz parte do **primeiro corte**, lado a lado com e-mail e senha.

- OAuth 2.0 / OpenID Connect (Authorization Code + PKCE, `state`, `nonce`), com validação do ID token e exigência de `email_verified`.
- Entidade `ExternalIdentity` (provider, `sub`, userId): o vínculo é pelo identificador do Google, não pelo e-mail. Um `User` pode ter senha, Google ou ambos, mas nunca nenhum método.
- Novo usuário via Google já nasce com e-mail verificado e sem senha.
- Se já existir conta com o mesmo e-mail, a vinculação só acontece com e-mail verificado pelo Google e gera evento de segurança.
- Convites podem ser aceitos com Google quando o e-mail coincide com o convidado.
- A sessão emitida é a mesma do login normal.

## Autorização e isolamento por loja

- Toda requisição de dados de loja resolve o `TenantContext` (loja ativa) e verifica que o usuário tem Membership ativa nela.
- Checagens de permissão via Symfony Voters (`is_granted('campaign.execute', $store)`).
- Repositórios de dados de loja exigem o tenant: não existe consulta sem `storeId`.
- Com Swoole, teste obrigatório garantindo que usuário e tenant não vazam entre requisições.

## Cliente final (consumidor)

O Club exige que clientes da loja acessem um portal. Eles **não** são membros da equipe: são uma identidade separada, por loja, provavelmente com login sem senha (link mágico ou código pelo WhatsApp). Fica fora do primeiro corte do IAM, mas o modelo deve reservar espaço para um segundo tipo de identidade (`Customer`/`Member`) sem misturar com `User`.

## Auditoria

Registrar eventos de segurança: login com sucesso/falha, troca de senha, convite enviado/aceito, mudança de papel, remoção de membro, transferência de propriedade. Esses eventos alimentam a trilha de auditoria exigida pelo produto.

## Critérios de aceite do módulo (primeiro corte)

- [ ] Pessoa se cadastra, verifica e-mail, faz login e logout.
- [ ] Pessoa se cadastra e entra com Google; conta existente é vinculada com segurança.
- [ ] Ao criar a loja, quem criou vira Owner.
- [ ] Owner convida Owner ou Manager por e-mail; convite expira e pode ser revogado.
- [ ] Manager convida apenas Manager e não acessa cobrança.
- [ ] Último Owner não pode ser removido nem rebaixado.
- [ ] Usuário sem Membership ativa recebe 403/404 em dados da loja.
- [ ] Eventos de segurança ficam registrados.
- [ ] Deptrac garante que nenhum módulo usa classes internas do IAM.

## Questões em aberto

1. JWT + refresh ou sessão stateful? (ver acima)
2. Precisamos de um papel somente leitura no lançamento?
3. Admin da plataforma: usuário comum com flag ou identidade separada?
4. Login do cliente final: link mágico por e-mail ou código pelo WhatsApp?
