# Contributing

This repository follows a **pull-request-based workflow**, as a real project team would. Nothing is committed directly to `main`. Every change goes through a short-lived branch and a pull request, and reaches `main` as a single squashed commit.

## Workflow

1. **Start from an up-to-date `main`.**
   ```powershell
   git switch main
   git pull
   ```
2. **Create a branch** (see [Branch naming](#branch-naming)).
   ```powershell
   git switch -c <type>/<short-description>
   ```
3. **Commit** your work (see [Commit messages](#commit-messages)). Keep one concern per branch.
4. **Push** the branch.
   ```powershell
   git push -u origin <type>/<short-description>
   ```
5. **Open a pull request** against `main` (see [Pull requests](#pull-requests)).
6. **Resolve every conversation** on the PR. Merging is blocked until all are resolved.
7. **Squash and merge.** It is the only merge method enabled.
8. **Delete the branch**, both on GitHub (the button after merging) and locally:
   ```powershell
   git switch main
   git pull
   git branch -d <type>/<short-description>
   ```
   Because squash merging rewrites the history, git may report the branch as "not fully merged". Once you have confirmed the PR is merged, use `git branch -D` instead.

## Branch naming

Use the form `<type>/<short-description>`, **lowercase and hyphen-separated**, for example `docs/moodle-understanding`.

| Prefix     | Use for                                                       | Example                      |
|------------|---------------------------------------------------------------|------------------------------|
| `feature/` | New capability: tests, page objects, framework features       | `feature/playwright-scaffold` |
| `fix/`     | Fixing a broken test, script or doc                           | `fix/reset-script-timeout`   |
| `docs/`    | Documentation-only changes                                    | `docs/readme`                |
| `chore/`   | Repo housekeeping: config, tooling, conventions               | `chore/repo-setup`           |
| `infra/`   | Environments and infrastructure: Docker, CI                   | `infra/docker-environments`  |

## Commit messages

- **Subject:** imperative mood, under about 72 characters, no trailing period. For example, `Add Docker test environment with snapshot reset`, not `Added docker stuff.`
- **Body:** after a blank line, explain **why** the change is needed. The diff already shows *what* changed.

## Pull requests

- **Title:** written like a commit subject. With squash merging, **the PR title becomes the commit on `main`**, so make it meaningful.
- **Description** covers three things:
  - **What** changed
  - **Why** it changed
  - **How it was verified**: the commands run and their output, or the checks done. Report failures honestly.
- One concern per PR. If a PR grows a second topic, split it.

## Branch protection: the `protect-main` ruleset

`main` is protected by a repository **ruleset** named `protect-main` (Settings → Rules → Rulesets).

| Setting | Value | Why |
|---|---|---|
| Enforcement status | **Active** | Rules are enforced, not just evaluated. |
| Target branches | **Default branch** (`main`) | Keeps protecting `main` even if the branch is renamed. |
| Bypass list | **Empty** | No one, including the repo admin, can skip the rules. The PR workflow applies to everyone. |
| Restrict deletions | **On** | `main` cannot be deleted. |
| Block force pushes | **On** | `main` history can never be rewritten. |
| Require a pull request before merging | **On**, **0 required approvals** | All changes go through a PR. There are 0 approvals because the project has a single maintainer, and GitHub does not let you approve your own PR. |
| Require conversation resolution before merging | **On** | Every review comment must be addressed before merging. |
| Require linear history | **On** | No merge commits on `main`, so the history stays a straight, readable line. |
| Allowed merge methods | **Squash only** | One commit per PR on `main`, titled by the PR title. |

### Planned changes

| When | Change |
|---|---|
| Playwright runs in GitHub Actions | **Require status checks to pass** (the CI test job) before merging. |
| A collaborator joins | **Require 1 approval** and **dismiss stale approvals** when new commits are pushed. |
| Optional | **Require signed commits.** |

### Verifying the rules

- **A direct push to `main` is rejected** with error `GH013`:
  ```text
  remote: error: GH013: Repository rule violations found for refs/heads/main.
  remote: - Changes must be made through a pull request.
  ```
- **Squash and merge is the only merge option** shown on a pull request.
- **Note:** rulesets are **not enforced on private repositories on GitHub Free**. They can be created, but they have no effect. This repository is public, so the rules are enforced.

### References (GitHub Docs)

- [About rulesets](https://docs.github.com/en/repositories/configuring-branches-and-merges-in-your-repository/managing-rulesets/about-rulesets)
- [Creating rulesets for a repository](https://docs.github.com/en/repositories/configuring-branches-and-merges-in-your-repository/managing-rulesets/creating-rulesets-for-a-repository)
- [Available rules for rulesets](https://docs.github.com/en/repositories/configuring-branches-and-merges-in-your-repository/managing-rulesets/available-rules-for-rulesets)
- [Managing rulesets for a repository](https://docs.github.com/en/repositories/configuring-branches-and-merges-in-your-repository/managing-rulesets/managing-rulesets-for-a-repository)
- [Troubleshooting rules](https://docs.github.com/en/repositories/configuring-branches-and-merges-in-your-repository/managing-rulesets/troubleshooting-rules)
