---
name: implement-spec
description: Implement a spec (issue) from the VitrineIA v2 GitHub Project end to end, from reading the issue to a PR with green CI. Use when asked to implement an issue/spec by number.
---

# Implement a spec

1. **Read** the issue: `gh issue view <N> --repo VitrineIA/vitrineia`. Also read the docs it cites (`docs/specs`, `docs/adr`, `docs/api/openapi.yaml`).
2. **Branch**: use the branch linked to the issue if there is one (`gh issue develop --list <N>`); otherwise create it from `main`. Update it with `main` before starting.
3. **Plan**: list the issue's acceptance criteria and map each one to code + test.
4. **Implement** following `CLAUDE.md` and, on the backend, the `new-use-case` skill. One commit per coherent step.
5. **Verify**: `make test`, `make lint` (backend) and `make app-lint app-test app-build` (frontend) passing.
6. **Contract**: if the API changed, update `docs/api/openapi.yaml`.
7. **PR**: `gh pr create` with `Closes #<N>`, filling in the template (what changed, how to test, checklist). Check off the acceptance criteria met in the issue.
8. **Project**: the issue's item moves to "In Progress" when the PR is opened and to "Done" when it is merged.

Never mark a criterion as done without a test or check that proves it.
