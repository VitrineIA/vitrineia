# ADR 0003: Modular monolith with bounded contexts (DDD)

- **Status:** Accepted
- **Date:** 2026-12-12

## Context
The product has distinct domains (IAM, Store, Activate, Intelligence, Club, Billing) that share data and infrastructure but evolve at different paces. The team is small: microservices would be an operational cost with no return right now.

## Decision
One Symfony application, with one module per bounded context in `src/Module/<Context>`, Domain / Application / Infrastructure / Presentation layers, and communication between modules only through `Contracts` or events. Boundaries are enforced with Deptrac in CI. Details in [backend-modules.md](../architecture/backend-modules.md).

## Consequences
- Single deployment and simple local transactions.
- A module can be extracted as a service in the future, if needed.
- More ceremony per feature (layers, mappings), offset by conventions and generators documented for agents.
