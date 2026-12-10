# Documentation

## Index

| Document | What it covers |
|---|---|
| [moodle-understanding.md](moodle-understanding.md) | QA analysis of Moodle 5.3.2: what it is, business flows and their state lifecycles, invariants (test oracles), high-risk areas, architecture, and what all of this means for the automation suite |
| [docker-environments.md](docker-environments.md) | The Docker sandbox (:8080) and test (:8090) environments: architecture, design decisions, how the test baseline is built, verification, problems and fixes |
| [../docker/README.md](../docker/README.md) | Day-to-day command reference for `scripts/moodle.ps1`, and testing notes |

Repository-level docs: [README](../README.md) (goal, scope, stack, status) · [CONTRIBUTING](../CONTRIBUTING.md) (workflow, branch protection).

## Work log

| Date | Work | Docs |
|---|---|---|
| 2026-12-10 | Repo conventions: `.gitignore`, contributing guide, `protect-main` ruleset created and verified (direct push rejected with `GH013`) | [CONTRIBUTING.md](../CONTRIBUTING.md) |
| 2026-12-10 | README: goal, scope, workflow, tech stack. Moodle pinned to **5.3.2** (`v5.3.2`) | [README.md](../README.md) |
| 2026-12-10 | Cloned `moodle-source/` at `v5.3.2` and wrote the QA analysis of Moodle from the source | [moodle-understanding.md](moodle-understanding.md) |
| 2026-12-10 | Docker sandbox and test environments (PHP 8.4, PostgreSQL 17, Mailpit), `scripts/moodle.ps1`, test baseline snapshot, reset in ≈19 s | [docker-environments.md](docker-environments.md), [docker/README.md](../docker/README.md) |
