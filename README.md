# Moodle-TestingFramework

An end-to-end QA automation framework for [Moodle LMS](https://github.com/moodle/moodle), built as a hands-on training project in test automation.

## Goal

Learn the **full QA automation cycle** on a real, complex application:

- **Understand** Moodle's features and business rules well enough to say what "correct" means.
- **Design** test plans and test cases the way a QA team would.
- **Automate** them with a maintainable **Playwright + TypeScript** framework.
- **Run, triage and report**: classify failures and write clear bug reports.

All test design is **original work**, based on the product's behaviour and its source code. Moodle's own Behat (`.feature`) and PHPUnit suites are **deliberately not used as a reference**, so the analysis and test design are our own.

## How we work

- **Human-guided, AI-implemented.** A human QA engineer makes the decisions: scope, priorities, versions, design choices. [Claude Code](https://claude.com/claude-code) researches, proposes and implements.
- **Claude Code skills and subagents for each stage** of the QA cycle (analysis, planning, test design, automation, triage), with a **human review at every stage** before moving on.
- **Real-project practices:** branch-per-change, pull requests, squash merges, a protected `main`, and verification recorded in the docs. See [CONTRIBUTING.md](CONTRIBUTING.md).

## QA automation cycle

| # | Stage | Output |
|---|---|---|
| 1 | **Analyse** | Moodle feature documentation: concepts, business flows, rules and risks |
| 2 | **Plan** | Test plan: scope, approach, environments, entry and exit criteria |
| 3 | **Design** | Test cases traced to features and business rules |
| 4 | **Automate** | Playwright + TypeScript tests, with page objects for Moodle pages, forms and dialogs |
| 5 | **Run & triage** | Test runs and reports. Each failure is classified as a **product bug**, a **flaky test** or a **script issue**, and bug reports are written |

## Scope

### In scope

- **E2E UI testing of core LMS flows:** course setup, enrolment, activities (Assignment, Quiz, Forum), grading and the gradebook, and activity and course completion. We start with **one core flow** and expand from there.
- **Web Service (REST) API tests**, where they speed up test data setup or login.
- **Test documentation:** feature analysis, test plans, test cases.
- **Test reports.**
- **CI in GitHub Actions** (planned).

### Out of scope

- Performance, load and security testing.
- Moodle's own PHPUnit and Behat tests, and any changes to Moodle itself.
- The Moodle mobile app.
- Third-party plugins.

## Tech stack

| Area | Choice |
|---|---|
| Application under test | **Moodle 5.3.2** (tag `v5.3.2`, branch `MOODLE_503_STABLE`). PHP ≥ 8.3 |
| Test framework | Playwright + TypeScript |
| Environments | Two local Moodle sites in Docker: **sandbox** (manual exploration) and **test** (automated runs, reset to a fixed baseline) |
| AI assistance | Claude Code (skills and subagents) |
| CI | GitHub Actions (planned) |

The version is **pinned**: the reference source, Docker images and docs all use Moodle 5.3.2. We never use `latest` or `main`.

## Status

- [x] Repository conventions: workflow, branch protection ([CONTRIBUTING.md](CONTRIBUTING.md))
- [x] Moodle understanding: a QA analysis of the product ([docs/moodle-understanding.md](docs/moodle-understanding.md))
- [x] Docker environments: sandbox and test ([docs/docker-environments.md](docs/docker-environments.md))
- [ ] Claude Code skills and subagents for the QA cycle
- [ ] Playwright scaffold

## Running Moodle locally

Requires Docker Desktop and PowerShell 7. Two isolated Moodle 5.3.2 sites run from one compose file:

| Environment | URL | Use |
|---|---|---|
| **sandbox** | http://localhost:8080 | Manual exploration. Data persists, cron on |
| **test** | http://localhost:8090 | Automated tests. Reset to a fixed baseline before each run, cron off |

```powershell
./scripts/moodle.ps1 test setup      # first time: install, configure, save the baseline snapshot
./scripts/moodle.ps1 test reset      # before each test run (~19 s)
./scripts/moodle.ps1 sandbox up      # start the sandbox
```

Log in as `admin`. The password is generated per machine in `docker/env/secrets.env` (git-ignored). Captured email is at `/_/mail/` on each site. Full command reference: [docker/README.md](docker/README.md).

## Local reference source

A read-only clone of Moodle at the pinned version is kept locally in `moodle-source/` for analysis. It is git-ignored and is not part of this repo.

```powershell
git clone --depth 1 --branch v5.3.2 https://github.com/moodle/moodle.git moodle-source
```

`--branch v5.3.2` checks out the exact release tag. The `MOODLE_503_STABLE` branch keeps moving with weekly builds, so cloning the branch would not give the pinned version.
