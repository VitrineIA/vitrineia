# ADR 0005: Autenticação com access token JWT + refresh token rotativo em cookie

- **Status:** Aceito (decidido durante a implementação; revisar com os sócios)
- **Data:** 2026-12-13
- **Spec:** #9

## Contexto
O painel Next.js (`app.vitrineia.app`, inicialmente na Vercel) consome a API Symfony (`api.vitrineia.app`, VPS, Swoole). No futuro haverá app Expo e portais do Club por subdomínio. Precisamos de login por e-mail/senha e Google (#16).

## Opções
1. **Sessão stateful por cookie:** simples no browser, mas exige store de sessão compartilhado entre workers Swoole, CSRF em toda mutação e não serve bem ao app mobile.
2. **JWT de acesso curto + refresh token opaco rotativo em cookie HttpOnly (escolhida).**

## Decisão
- `POST /api/auth/login` (ou o callback do Google) emite:
  - **access token** JWT HS256, 15 minutos, `sub` = id do usuário, devolvido no corpo. O front guarda **em memória** e envia `Authorization: Bearer`.
  - **refresh token** opaco (32 bytes aleatórios), guardado apenas como hash SHA-256 em `iam_refresh_tokens`, enviado em cookie `vitrineia_refresh` (`HttpOnly`, `Secure` fora de dev, `SameSite=Lax`, `Path=/api/auth`, domínio configurável por `AUTH_COOKIE_DOMAIN`), validade 30 dias.
- `POST /api/auth/refresh` rotaciona: o token usado é marcado como substituído e um novo é emitido. **Reuso** de um token já rotacionado revoga toda a família (detecção de roubo).
- Logout revoga o refresh token atual; `allDevices` revoga todos. Redefinir/trocar senha revoga todos.
- CSRF: as rotas que leem o cookie (`/api/auth/refresh`, `/api/auth/logout`) só aceitam `POST` com `Content-Type: application/json` e `Origin` na allowlist (`FRONTEND_URL`); as demais usam Bearer e não dependem de cookie.
- CORS: `FRONTEND_URL` com `credentials: true`.
- Google: o fluxo começa por `POST /api/auth/google/url` e termina no callback da API, que define o cookie de refresh e redireciona para `${FRONTEND_URL}/auth/callback`. O front então chama `/api/auth/refresh`.
- App mobile (futuro): pode receber o refresh token no corpo em um endpoint dedicado e guardá-lo no SecureStore, sem mudar o modelo.

## Consequências
- API sem estado de sessão: nada a compartilhar entre workers Swoole além do banco.
- Revogação do access token não é imediata (até 15 min); ações sensíveis revalidam a membership no banco a cada requisição, então perder acesso à loja é imediato.
- Front precisa de um "silent refresh" ao carregar a página e ao receber 401.
