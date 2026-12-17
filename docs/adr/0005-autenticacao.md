# ADR 0005: Authentication with a JWT access token + rotating refresh token in a cookie

- **Status:** Accepted (decided during implementation; to be reviewed with the partners)
- **Date:** 2026-12-13
- **Spec:** #9

## Context
The Next.js dashboard (`app.vitrineia.app`, initially on Vercel) consumes the Symfony API (`api.vitrineia.app`, VPS, Swoole). In the future there will be an Expo app and Club portals on subdomains. We need login by email/password and Google (#16).

## Options
1. **Stateful cookie session:** simple in the browser, but requires a session store shared between Swoole workers, CSRF protection on every mutation, and does not suit the mobile app well.
2. **Short-lived access JWT + opaque rotating refresh token in an HttpOnly cookie (chosen).**

## Decision
- `POST /api/auth/login` (or the Google callback) issues:
  - an **access token**, JWT HS256, 15 minutes, `sub` = user id, returned in the body. The frontend keeps it **in memory** and sends `Authorization: Bearer`.
  - an opaque **refresh token** (32 random bytes), stored only as a SHA-256 hash in `iam_refresh_tokens`, sent in the `vitrineia_refresh` cookie (`HttpOnly`, `Secure` outside dev, `SameSite=Lax`, `Path=/api/auth`, domain configurable through `AUTH_COOKIE_DOMAIN`), valid for 30 days.
- `POST /api/auth/refresh` rotates: the token used is marked as replaced and a new one is issued. **Reuse** of an already rotated token revokes the whole family (theft detection).
- Logout revokes the current refresh token; `allDevices` revokes all of them. Resetting/changing the password revokes all of them.
- CSRF: the routes that read the cookie (`/api/auth/refresh`, `/api/auth/logout`) only accept `POST` with `Content-Type: application/json` and an `Origin` in the allowlist (`FRONTEND_URL`); the others use Bearer and do not depend on cookies.
- CORS: `FRONTEND_URL` with `credentials: true`.
- Google: the flow starts with `POST /api/auth/google/url` and ends at the API callback, which sets the refresh cookie and redirects to `${FRONTEND_URL}/auth/callback`. The frontend then calls `/api/auth/refresh`.
- Mobile app (future): it can receive the refresh token in the body from a dedicated endpoint and keep it in SecureStore, without changing the model.

## Consequences
- API with no session state: nothing to share between Swoole workers besides the database.
- Access token revocation is not immediate (up to 15 min); sensitive actions revalidate the membership in the database on every request, so losing access to the store is immediate.
- The frontend needs a "silent refresh" when loading the page and when receiving a 401.
