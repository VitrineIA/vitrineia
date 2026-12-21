# ADR 0014: Bounded contexts for Activate, and the Nuvemshop integration

- **Status:** Accepted
- **Date:** 2026-12-21
- **Spec:** #38
- **Complements:** [ADR 0003](0003-modular-monolith-ddd.md) (modular monolith), [ADR 0007](0007-persistencia-orm.md) (persistence)

## Context
Activate needs store data (customers, orders, products), consent, a WhatsApp number, campaigns and billing. Putting all of it in one `Activate` module would tie Club and Intelligence to it: they use the same customers, the same number and the same spending limit. Spec #38 asks for the split to be decided before the first line of code.

## Decision

### Modules

| Module | Owns | Does not own |
| --- | --- | --- |
| `Integration` | Connection to the e-commerce platform, its token, import, webhooks, and a mirror of what the platform says about customers, orders and products | Consent, segmentation, any message |
| `Customer` (#39) | Customer profile, normalized phone, consent and opt-out | How the data arrived |
| `Messaging` (#40, #41, #42, #45) | WhatsApp number, templates, spending limit, sending | Who should receive a message and why |
| `Activate` (#43 to #47) | Policy, opportunities, campaigns, attribution | Sending, consent |
| `Billing` (#48) | Subscription and allowance | Money paid to Meta |

Dependencies point one way: `Activate` → `Messaging`, `Customer`, `Integration`; `Customer` → `Integration`. `Integration` knows none of them. As in ADR 0003, a module reads another one through its Integration API and reacts to its integration events. Only `Integration` exists today; each of the others is created by its own spec.

### Nuvemshop connection
- **The dashboard finishes the OAuth flow, not a public callback.** Nuvemshop redirects to a dashboard page, which posts `code` and `state` with the user's session. The `state` is single-use, expires in 10 minutes and only works for the user and store that started it. With a public callback, an attacker could send their own authorization link to a merchant and receive that merchant's customers.
- **One connection per store**, and an active Nuvemshop store belongs to a single VitrineIA store. A connection does not switch to another Nuvemshop store, because that would mix two customer bases.
- **The access token is encrypted** (XChaCha20-Poly1305) with `INTEGRATION_ENCRYPTION_KEY`, bound to the store id: a ciphertext copied to another store does not decrypt. Nuvemshop tokens do not expire, so a database leak must not expose them.

### Import and reconciliation
- **One mechanism for both.** An import run walks `webhooks → customers → products → orders`. The initial run filters by creation date; the hourly reconciliation filters by update date, going back 24 hours before the last synchronization.
- **One page per message, cursor in the database.** A page's data, the new cursor and the next message are committed in the same transaction. Interrupting the worker at any point loses at most one page of work, which is fetched again. Each message carries a step number, so a repeated message is ignored.
- **Periods adapt to the 10,000-item limit.** The run asks for the whole period and halves it when the result is too large.
- **Its own queue** (`integration`), consumed after `async`, so that a long import does not delay e-mails.

### Webhooks
- The endpoint checks the signature, queues the message and answers. Payloads bring only an id, so the worker **fetches the current state** instead of trusting the order of arrival. Writes also refuse a version older than the stored one.
- An uninstall notice is confirmed against the API, because a late retry could otherwise drop a store that has already reconnected.

### Mirror and privacy
- The mirror is written with DBAL (`INSERT … ON CONFLICT … WHERE`), an exception to ADR 0007: it is bulk data without invariants, and the version check must be atomic.
- **We keep only what a spec needs.** The tax id (CPF/CNPJ), addresses and `accepts_marketing` are not requested. The latter is consent for e-mail, not for WhatsApp (#39).
- Erasing a customer deletes the profile, unlinks the orders and leaves a marker with the external id, so that a later import does not bring the person back.
- A store erasure request removes everything, including the connection.

## Consequences
- Other modules can only pause on `StoreConnectionInterruptedIntegrationEvent`; campaigns (#45) must listen to it.
- When `Customer` (#39) copies data, it must also react to erasures. That event is created together with its first consumer.
- Losing `INTEGRATION_ENCRYPTION_KEY` forces every merchant to reconnect. No data is lost.
- The production worker must also consume the `integration` queue, and a systemd timer (`vitrineia-integration-reconcile`) starts the hourly routine. Run `make infra-sync-host` when deploying this change; the same timer pattern already runs the backups, so no scheduler package was added.
- Nuvemshop has no documented endpoint to revoke a token. Disconnecting from the dashboard deletes our copy; to remove the permission, the merchant uninstalls the app at Nuvemshop.
