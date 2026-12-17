# Spec: IAM (Identity and Access Management)

- **Module:** `src/Module/IAM`
- **Status:** Draft for review
- **Issues:** see the GitHub Project, label `iam`

## Goal

Authenticate the people who use VitrineIA and control what each of them can do in each store, with a model of roles and permissions that serves all products (Activate, Intelligence, Club).

## Actors

| Actor | Who they are | Where they act |
| --- | --- | --- |
| **Merchant (Owner)** | Whoever created the store on VitrineIA or received ownership | Store dashboard |
| **Team member** | Person invited by the merchant to manage the store | Store dashboard, according to their role |
| **End customer (consumer)** | The store's customer, e.g. a Club member | Store portal (outside the first cut, see below) |
| **Platform admin** | VitrineIA team | Internal backoffice (future) |

## Domain model

```
User (global identity)
  ├── id, email (unique), name, passwordHash, emailVerifiedAt, status
  └── 1..n Membership
Membership (user ↔ store link)
  ├── userId, storeId, role, status (invited | active | suspended), invitedBy
Store (tenant)  ← its lifecycle is owned by the Store module; IAM keeps only the reference
Role → set of Permissions (defined in code, versioned)
Invitation
  ├── storeId, email, role, token (hash), expiresAt, status
```

- A user can belong to several stores, with a different role in each one.
- The role lives in the **Membership**, not in the user.
- Every store has **at least one** active **Owner** (invariant).

## Initial roles

| Permission | Owner | Manager |
| --- | :-: | :-: |
| View and operate subscribed products (campaigns, analyses, club) | ✅ | ✅ |
| Configure integrations and autonomy policies | ✅ | ✅ |
| Invite and remove members | ✅ | ✅ (Managers only) |
| Change member roles | ✅ | ❌ |
| Invite another Owner | ✅ | ❌ |
| Manage billing, plans and credits | ✅ | ❌ |
| Transfer ownership / delete the store | ✅ | ❌ |

- An Owner can promote someone else to Owner (same level of power). The last Owner cannot leave or be demoted.
- Roles map to **granular permissions** (e.g. `campaign.execute`, `billing.manage`, `member.invite`). The code checks permissions, never role names. This allows adding roles (e.g. Operator, Read-only) or custom roles later without rewriting the checks.

## Merchant and team authentication

- Sign-up with email and password, with mandatory email verification before connecting a store.
- Login, logout, password recovery by email with a single-use, short-lived token.
- Password hashing with Symfony's native hasher (automatic argon2id/bcrypt).
- Rate limiting on login, sign-up and recovery (Symfony RateLimiter).
- **Session (proposal, to be confirmed in the technical spec):** short-lived access token (JWT) + rotating refresh token in an HttpOnly/Secure/SameSite cookie, with API and app on subdomains of `vitrineia.app`. Alternative: stateful cookie session. Decision recorded in an ADR before implementation.
- Outside the first cut: other social providers (Apple, Microsoft), 2FA, SSO. The model must not prevent adding them.

## Login with Google (priority)

Signing in with Google is part of the **first cut**, side by side with email and password.

- OAuth 2.0 / OpenID Connect (Authorization Code + PKCE, `state`, `nonce`), with ID token validation and `email_verified` required.
- `ExternalIdentity` entity (provider, `sub`, userId): the link is by Google's identifier, not by email. A `User` can have a password, Google or both, but never no method at all.
- A new user via Google starts with a verified email and no password.
- If an account with the same email already exists, linking only happens with an email verified by Google and generates a security event.
- Invitations can be accepted with Google when the email matches the invited one.
- The session issued is the same as for a regular login.

## Authorization and isolation by store

- Every request for store data resolves the `TenantContext` (active store) and checks that the user has an active Membership in it.
- Permission checks via Symfony Voters (`is_granted('campaign.execute', $store)`).
- Store data repositories require the tenant: there is no query without `storeId`.
- With Swoole, a mandatory test ensures that user and tenant do not leak between requests.

## End customer (consumer)

Club requires the store's customers to access a portal. They are **not** team members: they are a separate identity, per store, probably with passwordless login (magic link or code via WhatsApp). This is outside the first cut of IAM, but the model must leave room for a second type of identity (`Customer`/`Member`) without mixing it with `User`.

## Audit

Record security events: successful/failed login, password change, invitation sent/accepted, role change, member removal, ownership transfer. These events feed the audit trail required by the product.

## Module acceptance criteria (first cut)

- [ ] A person signs up, verifies their email, logs in and logs out.
- [ ] A person signs up and logs in with Google; an existing account is linked securely.
- [ ] When a store is created, its creator becomes Owner.
- [ ] An Owner invites an Owner or Manager by email; the invitation expires and can be revoked.
- [ ] A Manager invites only Managers and cannot access billing.
- [ ] The last Owner cannot be removed or demoted.
- [ ] A user without an active Membership receives 403/404 on store data.
- [ ] Security events are recorded.
- [ ] Deptrac ensures that no module uses IAM's internal classes.

## Open questions

1. JWT + refresh or stateful session? (see above)
2. Do we need a read-only role at launch?
3. Platform admin: regular user with a flag or a separate identity?
4. End customer login: magic link by email or code via WhatsApp?
