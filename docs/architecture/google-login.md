# Login with Google: configuration

The flow is OpenID Connect (Authorization Code + PKCE, `state` and `nonce`). Security details in `docs/specs/iam.md`
and ADR 0005.

## Credentials (once per environment)

1. Google Cloud Console → APIs & Services → OAuth consent screen: type **External**, scopes `openid`,
   `email`, `profile`.
2. Credentials → Create OAuth client ID → **Web application**.
3. Authorized redirect URI: `${API_URL}/api/auth/google/callback`.
   - Local: `http://localhost:8000/api/auth/google/callback`
4. Put `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET` in `apps/core/.env.local` (not versioned) or in the production
   environment variables. Never in a versioned file.

## Implemented rules

- The account is linked by Google's `sub`, never by email alone.
- `email_verified` is required.
- If the email already has a **verified** account, Google is linked to it.
- If the email has an **unverified** account with a password, the password is discarded and the sessions are revoked: whoever signed up
  did not prove they own the email (protection against pre-registration).
- Unlinking Google requires having a password (`last_login_method`).
- In tests the provider is replaced by `tests/Support/FakeGoogleIdentityProvider`.
