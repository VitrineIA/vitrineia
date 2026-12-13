# Login com Google: configuração

O fluxo é OpenID Connect (Authorization Code + PKCE, `state` e `nonce`). Detalhes de segurança em `docs/specs/iam.md`
e ADR 0005.

## Credenciais (uma vez por ambiente)

1. Google Cloud Console → APIs e serviços → Tela de consentimento OAuth: tipo **Externo**, escopos `openid`,
   `email`, `profile`.
2. Credenciais → Criar ID do cliente OAuth → **Aplicativo da Web**.
3. URI de redirecionamento autorizado: `${API_URL}/api/auth/google/callback`.
   - Local: `http://localhost:8000/api/auth/google/callback`
4. Coloque `GOOGLE_CLIENT_ID` e `GOOGLE_CLIENT_SECRET` em `apps/core/.env.local` (não versionado) ou nas variáveis
   do ambiente de produção. Nunca em arquivo versionado.

## Regras implementadas

- A conta é vinculada pelo `sub` do Google, nunca só pelo e-mail.
- `email_verified` é obrigatório.
- Se o e-mail já tem conta **verificada**, o Google é vinculado a ela.
- Se o e-mail tem conta **não verificada** com senha, a senha é descartada e as sessões revogadas: quem cadastrou
  não provou ser dono do e-mail (proteção contra pré-cadastro).
- Desvincular o Google exige ter senha (`last_login_method`).
- Nos testes o provedor é substituído por `tests/Support/FakeGoogleIdentityProvider`.
