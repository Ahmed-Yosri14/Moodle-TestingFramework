# Docker sandbox and test environments

## 1. Requirement

Run **two isolated local Moodle 5.3.2 sites** from **one compose file**, using the same design as the earlier ERPNext setup:

- **sandbox** (http://localhost:8080): for exploring by hand. Data persists, cron runs like production, and it restarts after a reboot.
- **test** (http://localhost:8090): the target for automated suites. It is reset to a fixed baseline before each run, cron is **off** (tests run the tasks they need explicitly), and it does not restart after a reboot.

Everything is driven by a single PowerShell script, uses pinned versions, keeps secrets per machine, and resets by **restoring a snapshot of both the database and moodledata**.

## 2. Result

| | sandbox | test |
|---|---|---|
| URL | http://localhost:8080 | http://localhost:8090 |
| Captured email (Mailpit) | http://localhost:8080/_/mail/ | http://localhost:8090/_/mail/ |
| Compose project | `moodle-sandbox` | `moodle-test` |
| Services | db, mailpit, install (one-shot), web, **cron** | db, mailpit, install (one-shot), web |
| Volumes | `moodle-sandbox_dbdata`, `moodle-sandbox_moodledata` | `moodle-test_dbdata`, `moodle-test_moodledata` |
| Restart policy | `unless-stopped` | `no` |
| Debugging | Off | Developer (32767), displayed |
| Baseline | — | `docker/snapshots/test/baseline/` (db.dump 1.8 MB + moodledata.tar) |
| Reset time | — | **≈19 s** (measured 3×: 19.7 / 18.6 / 19.1 s) |

Day-to-day usage: [docker/README.md](../docker/README.md).

## 3. Files added

| File | Purpose |
|---|---|
| `docker/compose.yaml` | The whole stack, parameterised by env files. One compose project per environment |
| `docker/env/common.env` | Pinned versions (Moodle tag + commit, image digests) and shared site defaults |
| `docker/env/sandbox.env`, `docker/env/test.env` | Project name, port, restart policy, profiles, fixed site data, debug level |
| `docker/env/secrets.env` | **Generated** on first run (random 24-character DB and admin passwords). Git-ignored |
| `docker/web/Dockerfile` | Web image: `moodlehq/moodle-php-apache` with Moodle `v5.3.2` built in (commit-checked) |
| `docker/web/config.php` | Moodle config that reads everything from environment variables. Holds no secrets |
| `docker/web/apache/mailpit.conf` | Proxies Mailpit at `/_/mail/` (same approach as `moodlehq/moodle-docker`) |
| `docker/web/bin/moodle-install` | Idempotent install, run by the one-shot `install` service |
| `docker/web/bin/moodle-is-installed` | Checks whether the Moodle schema exists (exit 0/1/2) |
| `docker/snapshots/<env>/` | Snapshots (db.dump + moodledata.tar + snapshot.json). Git-ignored |
| `docker/README.md` | Command reference and testing notes |
| `scripts/moodle.ps1` | The single entry point |
| `.gitattributes` | Forces LF line endings for files used inside containers |

## 4. Architecture of one environment

```text
                       host (Windows 11, Docker Desktop)
   browser / Playwright ──► 127.0.0.1:<8080|8090>
                                   │
   ┌────────────── compose project moodle-<env> (own network) ─────────────────┐
   │                               ▼                                           │
   │   ┌───────────────────────────────────────────┐   SMTP :1025  ┌─────────┐ │
   │   │ web  (Apache + PHP 8.4, docroot public/)  │──────────────►│ mailpit │ │
   │   │  /_/mail/  ── reverse proxy ──────────────┼──── :8025 ───►│         │ │
   │   └───────────────┬───────────────────────────┘               └─────────┘ │
   │                   │ pgsql :5432                                           │
   │   ┌──────────┐    ▼                                                       │
   │   │ install  │──►┌──────────────────┐                                     │
   │   │ one-shot │   │ db  PostgreSQL 17│◄── /snapshots (bind: docker/snapshots/<env>)
   │   └──────────┘   └──────────────────┘                                     │
   │   ┌──────────┐        volume dbdata                                       │
   │   │ cron     │ (sandbox only)                                             │
   │   └──────────┘                                                            │
   │   web, install, cron, tools ── volume moodledata (/var/www/moodledata)    │
   └───────────────────────────────────────────────────────────────────────────┘

Startup order:  db (healthy) ─► install (completed successfully) ─► web (healthy) ─► cron
                mailpit (healthy) ─► web
```

- **Code** is built into the image (`/var/www/html`, read-only in practice). **State** is the `dbdata` and `moodledata` volumes only.
- The base image detects `/var/www/html/public` and uses it as Apache's `DocumentRoot` (Moodle ≥ 5.1 layout). It also already has `FallbackResource /r.php` for Moodle's router, so `config.php` sets `$CFG->routerconfigured = true`.
- Only `web` publishes a port, bound to `127.0.0.1`. The database and Mailpit are reachable only inside the project network.

## 5. Design decisions and the best practices behind them

| # | Decision | Best practice / reason |
|---|---|---|
| D1 | Base image **`moodlehq/moodle-php-apache`**, not Bitnami and not the full `moodle-docker` kit | Maintained by Moodle HQ and rebuilt weekly. Bitnami Moodle images are deprecated. `moodle-docker` targets core developers (Behat/PHPUnit, fixed passwords, one site per checkout), so it is used only as a reference |
| D2 | **PHP 8.4** | Moodle 5.3 requires ≥ 8.3. Moodle's own CI for 5.3 runs mainly on 8.4 (`.github/workflows`: 6 jobs on 8.4, 3 on 8.3) |
| D3 | **PostgreSQL 17.12** | The 5.3 minimum (`environment.xml`) and the `moodle-docker` default. `pg_dump`/`pg_restore` give fast, reliable snapshots |
| D4 | **Pinned versions, never `latest`**: tag **and** digest for every image, Moodle tag **and** commit | Tags such as `8.4-bookworm` are rebuilt weekly, so a digest makes the build reproducible. The image build fails if `v5.3.2` ever resolves to a different commit |
| D5 | **Moodle code built into the image**, not bind-mounted | Bind-mounting about 30k PHP files from NTFS into Docker Desktop's Linux VM is very slow. Built-in code is immutable, so site state = DB + moodledata exactly |
| D6 | **One compose file, one compose project per environment** (`name: ${COMPOSE_PROJECT_NAME}`) | The same definition everywhere. Separate containers, networks and volumes per environment |
| D7 | **Layered env files** (`common` → `<env>` → `secrets`) with **`${VAR:?}` guards** | Fails fast with a clear message when a variable is missing (verified: without secrets, `config` reports `DB_PASSWORD missing - scripts/moodle.ps1 generates docker/env/secrets.env`) |
| D8 | **Secrets per machine**, generated on first run and git-ignored | Random 24-character passwords from `RandomNumberGenerator`, meeting Moodle's password policy. Never printed in docs, commits or PRs |
| D9 | `config.php` reads **environment variables** | One config for every environment. No secrets in the image or the repo |
| D10 | **Healthchecks + ordered startup** (`service_healthy`, `service_completed_successfully`), **no sleeps** | `up --wait` returns only when everything is ready. `start_interval` probes every 1–2 s during startup |
| D11 | **Idempotent install** (one-shot service that skips if installed) | `up` is always safe to repeat (second `up`: 13 s, "already installed, nothing to do") |
| D12 | **Publish only the web server, on `127.0.0.1`** | No DB or Mailpit port on the host. Nothing is exposed to the network. Mailpit is reached through the web server at `/_/mail/` |
| D13 | **Log rotation** (`json-file`, 10 MB × 3) on every service | Long-running sandboxes cannot fill the disk |
| D14 | **Restart policy per environment** | The sandbox behaves like a server (`unless-stopped`). The test site starts only when asked (`no`) |
| D15 | **Cron off in test** (`cron_enabled=0`, no cron service) | Deterministic tests: background work happens only when a test runs the task (`--force` required, which was found in the Moodle source in Phase 3) |
| D16 | **Deterministic baseline built by script** (`test setup`) | Same settings every time: UTC timezone (forced), `en`, developer debugging, cron off, **empty ad-hoc queue**, caches purged |
| D17 | **Reset = restore a snapshot of DB _and_ moodledata**, not cleanup | Cleanup misses data and gets slower as the suite grows. Restoring both keeps files and database rows consistent |
| D18 | **Snapshots on the host** (`docker/snapshots/<env>/<name>/`), outside the volumes | Survive `destroy`, can be inspected and copied. `snapshot.json` records the Moodle version, commit and DB image |
| D19 | **Safety snapshot before upgrade** | `upgrade` always saves `pre-upgrade-<timestamp>` first, so a failed upgrade can be undone with `reset` |
| D20 | **YAML literal blocks (`\|`)** for multi-line shell | Folded `>` joins lines and broke the ERPNext setup. Longer logic lives in scripts (`moodle-install`) |
| D21 | **Mailpit in both environments** (`axllent/mailpit:v1.34.1`) | Matches `moodlehq/moodle-docker`, which always runs Mailpit and sets `$CFG->smtphosts = 'mailpit:1025'`. Tests can check notifications through the API. Nothing is ever delivered |
| D22 | **`.gitattributes` forcing LF** for container files | `core.autocrlf=true` on Windows would add CRLF and break shell scripts in Linux containers |

## 6. How the test baseline is built

`./scripts/moodle.ps1 test setup` (about 2.5 min from empty volumes):

1. **Secrets:** generate `docker/env/secrets.env` if it is missing.
2. **Up:** build the image if needed, start `db` + `mailpit`, run `install`, then start `web` and wait until it is healthy.
3. **Install** (only when the schema is missing): `admin/cli/install_database.php --agree-license --lang=en --adminuser=admin --adminpass=… --adminemail=admin@moodle-test.test --fullname="Moodle Test" --shortname=test --supportemail=… --noreplyemail=…`
4. **Fixed site settings** through `admin/cli/cfg.php`:

   | Setting | Value |
   |---|---|
   | `timezone`, `forcetimezone` | `UTC` |
   | `debug` / `debugdisplay` | `32767` (DEBUG_DEVELOPER) / `1` |
   | `noreplyaddress` | `noreply@moodle-test.test` |
   | `smtphosts` (in `config.php`) | `mailpit:1025` |

5. **Cron off:** `admin/cli/cron.php --disable` (`cron_enabled = 0`).
6. **Drain the ad-hoc queue:** `admin/cli/adhoc_task.php --execute --force`. Install queues 3 tasks, for example `build_installed_themes_task`.
7. **Purge caches:** `admin/cli/purge_caches.php`.
8. **Snapshot `baseline`:** stop `web` (no writes) → `pg_dump --format=custom` → `tar` of moodledata (excluding `cache`, `localcache`, `sessions`, `temp`) → `snapshot.json` → start `web` again.

**Reset** (`test reset`): stop `web` → `dropdb --force` + `createdb` → `pg_restore --jobs=4` → empty moodledata and untar → `up --wait` → purge caches.

## 7. Verification performed

Host: Windows 11 Pro, Docker Desktop with Docker Engine **29.10.1**, Docker Compose **v5.8.1**, 16 CPUs and 15.5 GiB memory available to Docker, x86_64.

| # | Check | Command / method | Result |
|---|---|---|---|
| V1 | Compose config is valid for both environments | `docker compose … --env-file common/<env>/secrets config --quiet` | `exit=0` for sandbox and test. Active services: sandbox `db install mailpit web cron`, test `db install mailpit web` |
| V2 | `${VAR:?}` guards work | `config` without `secrets.env` | Fails: `required variable DB_PASSWORD is missing a value: DB_PASSWORD missing - scripts/moodle.ps1 generates docker/env/secrets.env` |
| V3 | Image builds from the pinned commit | `docker compose build` | Built in 102 s. Commit check passed. `moodle-testing/web:5.3.2-php8.4` (416 MB content) |
| V4 | `test up`: every service healthy | `./scripts/moodle.ps1 test up` | `db`, `mailpit`, `web` **healthy**. `install` exited 0 (`Installation completed successfully.`). 115 s on first run |
| V5 | Install is idempotent | Second `test up` | 13 s. `moodle-install: Moodle is already installed, nothing to do.` |
| V6 | Login page on :8090 | `curl http://localhost:8090/login/index.php` | `HTTP 200`, `<title>Log in to the site \| test</title>`, username field present |
| V7 | Document root is `public/`, and `config.php` is not exposed | Container log + curl | `$APACHE_DOCUMENT_ROOT: /var/www/html/public`. `/config.php` is the `public/` loader (0-byte body). `/../config.php` → `HTTP 400` |
| V8 | `test setup` succeeds | `./scripts/moodle.ps1 test setup` (from empty volumes) | `exit 0`, 148 s. Snapshot `baseline` saved in 10.8 s |
| V9 | Baseline settings applied | `cli cfg.php --name=…` | `timezone UTC`, `forcetimezone UTC`, `debug 32767`, `debugdisplay 1`, `cron_enabled 0`, `smtphosts mailpit:1025`, `release 5.3.2 (Build: 20261207)` |
| V10 | Baseline has an empty ad-hoc queue | `count_records('task_adhoc')` | `0` in the baseline and `0` after reset |
| V11 | **Reset round-trip** | Create a course, count, reset, count (×3) | `0 → 1 → reset → 0` on all 3 runs. **19.7 s / 18.6 s / 19.1 s** |
| V12 | Email captured by Mailpit | `email_to_user()` + `GET /_/mail/api/v1/messages` | 1 message, `Mailpit check`, to `admin@moodle-test.test`, from `noreply@moodle-test.test`. Cleared with `DELETE` (`HTTP 200`) |
| V13 | Tasks in test only run explicitly | `scheduled_task.php --execute=…` without / with `--force` | Without: `Cron is disabled. Use --force to override.` (exit 1). With: `Scheduled task complete: Calculate regular completion data` (exit 0). `adhoc_task.php --execute --force` → exit 0 |
| V14 | `sandbox up` on :8080 with cron | `./scripts/moodle.ps1 sandbox up` + `setup` | All services healthy, `login HTTP 200`, `cron_enabled 1`. Cron container `restarts=0`, 31 scheduled tasks executed in its first minute |
| V15 | Volumes are isolated | `docker volume ls`, mounts, course counts | 4 separate volumes. A course created in the sandbox → sandbox `1`, test `0` |
| V16 | Restart policy, log rotation, port binding | `docker inspect` | sandbox `unless-stopped`, test `no`. All `json-file 10m×3`. Ports `127.0.0.1:8080` / `127.0.0.1:8090` only. `db` has no published port |
| V17 | Upgrade path | `./scripts/moodle.ps1 test upgrade` (same version) | Safety snapshot `pre-upgrade-…` saved, image rebuilt, `No upgrade needed for the installed version 5.3.2`. Exit 0 |
| V18 | `destroy` asks for confirmation | Answered `no` | `Cancelled.` Volumes still present |
| V19 | Secrets and snapshots are git-ignored | `git check-ignore -v` | `.gitignore:6:docker/env/secrets.env`, `.gitignore:9:docker/snapshots/`, `.gitignore:3:/moodle-source/` |
| V20 | Resource use | `docker stats` (both environments running) | web 55–93 MiB, db 72–75 MiB, cron 48 MiB, mailpit 9 MiB |

## 8. Problems found during setup, and the fixes

| # | Problem | Cause | Fix |
|---|---|---|---|
| P1 | Image build failed: `fatal: Unable to read current working directory` | The base image's `WORKDIR` is `/var/www/html`. The build deleted that directory while it was the current directory, then ran `git clone` | `cd /` before `rm -rf /var/www/html` in the Dockerfile |
| P2 | Arguments such as `-d`, `-T` and `--force` would have been captured by PowerShell, not passed to docker or Moodle | An advanced function or script (`[CmdletBinding()]`, `[Parameter()]`) binds dash-prefixed tokens as its own parameters | `scripts/moodle.ps1` and `Invoke-Compose` use plain `$args`. A test confirmed every token reaches the target unchanged |
| P3 | The baseline contained **3 pending ad-hoc tasks** from install | `install_database.php` queues tasks (e.g. `build_installed_themes_task`), and with cron off nothing runs them | `setup` drains the queue (`adhoc_task.php --execute --force`) before the snapshot, so tests only see tasks they caused |
| P4 | Reset took ≈21.5 s | Timed each step: `pg_restore` 9.0 s was the biggest cost (≈500 tables restored one at a time) | `pg_restore --jobs=4` (6.6 s; `--jobs=8` saved only 0.8 s more), plus `start_interval` healthchecks so `up --wait` returns as soon as Moodle answers. Reset is now ≈19 s |

## 9. Operating notes

- **First run** pulls the base images and builds the web image (about 2 min. The image uses about 2 GB of disk including its base). Later `up` takes about 15 s.
- **Credentials:** user `admin`, password in `docker/env/secrets.env`. If you delete `secrets.env` while volumes exist, the new DB password will not match the existing database. Run `destroy`, then `setup` again.
- **Changing a version:** edit `docker/env/common.env` (tag + digest, or Moodle tag + commit), then run `upgrade`. Never use floating tags.
- **Snapshots are large-ish binary files** in `docker/snapshots/`, which is git-ignored. Delete old `manual-*` and `pre-upgrade-*` folders when no longer needed.
- **Settings changed outside the UI** need `cli purge_caches.php`.
- **Both environments can run together.** Together they use about 400 MiB of RAM.
- The image is shared by `install`, `web`, `cron` and `tools`. Compose reports "Built" once per service, but every build after the first is fully cached.

## 10. Next steps

1. **Web Service test user in the baseline:** enable web services and the REST protocol, create a dedicated user with a least-privilege role and a token, and save them in `baseline` (see open question 4 in [moodle-understanding.md](moodle-understanding.md#10-open-questions-for-the-team)).
2. **Playwright + TypeScript scaffold** pointing at `http://localhost:8090`, with a global setup that runs `scripts/moodle.ps1 test reset`, and helpers for running tasks and reading Mailpit.
3. **Faster reset (optional):** keep a PostgreSQL template database per snapshot (`createdb -T`), which would replace most of the 6.6 s `pg_restore`.
4. **CI (GitHub Actions):** needs a bash equivalent of `scripts/moodle.ps1`.
