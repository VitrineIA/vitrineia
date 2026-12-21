# Nuvemshop connection

Decisions and their reasons are in [ADR 0014](../adr/0014-activate-bounded-contexts.md). This page covers setup and operation.

## Configuration (once per environment)

1. In the Nuvemshop partner panel, create an app with **read** permission for customers, orders and products.
2. Fill in the app's URLs:

   | Field | Value |
   | --- | --- |
   | Redirect after installation | `${FRONTEND_URL}/configuracoes/integracoes/nuvemshop` |
   | Store redact webhook | `${API_URL}/api/webhooks/nuvemshop/store-redact` |
   | Customers redact webhook | `${API_URL}/api/webhooks/nuvemshop/customers-redact` |
   | Customers data request webhook | `${API_URL}/api/webhooks/nuvemshop/customers-data-request` |

3. Set `NUVEMSHOP_APP_ID`, `NUVEMSHOP_CLIENT_SECRET` and `INTEGRATION_ENCRYPTION_KEY` (`openssl rand -base64 32`): locally in `apps/core/.env.local`, in production in `infra/env/core.env`.
4. In production, run `make infra-env` and `make infra-sync-host`. The second one updates the worker and starts the hourly timer.

The other webhooks (customers, orders, uninstall, suspension) are registered by the app itself at the start of each import.

## Running locally

- Nuvemshop does not accept `localhost` for webhooks. With an `API_URL` that is not HTTPS, registration is skipped and changes arrive through reconciliation.
- There is no timer in development. Run `make console integration:reconcile`; the worker (`make messenger`) does the rest.

## Connection states

| State | Meaning |
| --- | --- |
| `not_connected` | Never connected, or all data was erased |
| `connected` | Authorized, import queued |
| `importing` | Bringing customers, products and orders |
| `synchronized` | Up to date; webhooks and the hourly routine keep it so |
| `failed` | Stopped. `failureReason` is `access_revoked` (reconnect), `payment_required` (overdue Nuvemshop plan) or `provider_unavailable` (continues from where it stopped, on its own or through "try again") |
| `disconnected` | By the merchant or by uninstalling. The token is deleted; the data stays until a store redact |

## Points to confirm with a real store

The documentation is silent or ambiguous here, and the automated tests use a fake platform:

- Whether privacy webhooks, which are set in the panel, carry the same signature as the ones created through the API. We reject unsigned notices.
- The status returned by a query with more than 10,000 results. Any 4xx for a wide period makes the import halve it.
- That an empty list is answered with 404, which we treat as "no results".
