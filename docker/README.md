# Docker environments

Two isolated Moodle **5.3.2** sites from one compose file, driven by a single script. The full design, decisions and verification are in [docs/docker-environments.md](../docs/docker-environments.md).

| | sandbox | test |
|---|---|---|
| Purpose | Explore by hand | Target for automated suites |
| Moodle | http://localhost:8080 | http://localhost:8090 |
| Mailpit (captured email) | http://localhost:8080/_/mail/ | http://localhost:8090/_/mail/ |
| Compose project | `moodle-sandbox` | `moodle-test` |
| Data | Persists | Reset to the `baseline` snapshot before each run |
| Cron | **On** (`cron` service, like production) | **Off**: tests run the tasks they need |
| Debugging | Off (production-like) | Developer level, shown on the page |
| Restart after reboot | Yes (`unless-stopped`) | No |

Admin user: `admin`. The password is `MOODLE_ADMIN_PASSWORD` in `docker/env/secrets.env`, generated on first run, per machine and git-ignored.

## What runs in each environment

| Service | Image | Role | sandbox | test |
|---|---|---|:-:|:-:|
| `db` | `postgres:17.12-bookworm` (pinned by digest) | Database | ✓ | ✓ |
| `mailpit` | `axllent/mailpit:v1.34.1` (pinned by digest) | Catches all outgoing email. UI and API proxied at `/_/mail/` | ✓ | ✓ |
| `install` | `moodle-testing/web:5.3.2-php8.4` | One-shot. Installs Moodle if the schema is missing, then exits | ✓ | ✓ |
| `web` | `moodle-testing/web:5.3.2-php8.4` | Apache + PHP 8.4 serving `public/`. The only published port (`127.0.0.1`) | ✓ | ✓ |
| `cron` | `moodle-testing/web:5.3.2-php8.4` | Runs `admin/cli/cron.php` continuously | ✓ | — |
| `tools` | `moodle-testing/web:5.3.2-php8.4` | Helper used by `snapshot`/`reset`. Never left running | on demand | on demand |

## Command reference

Run from the repo root in PowerShell 7: `./scripts/moodle.ps1 <sandbox|test> <command> [args]`

| Command | What it does |
|---|---|
| `up` | Build the image if needed, start everything, and wait until every service is healthy |
| `down` | Stop and remove containers. **Keeps** data volumes and snapshots |
| `status` | Show containers and their health |
| `logs <service> [opts]` | Last 200 log lines of a service, e.g. `logs web`, `logs cron -f` |
| `shell` | Bash shell in the web container, as `www-data` |
| `cli <script.php> [args]` | Run `admin/cli/<script.php>` as `www-data`, e.g. `cli purge_caches.php` |
| `setup` | Apply the fixed site settings. For **test**: disable cron, drain ad-hoc tasks, purge caches, and save the `baseline` snapshot |
| `snapshot [name]` | Save database + moodledata to `docker/snapshots/<env>/<name>/` (default name `manual-<timestamp>`) |
| `reset [name]` | Restore database + moodledata from a snapshot (default `baseline`), then purge caches |
| `upgrade` | After changing versions in `docker/env/common.env`: safety snapshot, rebuild, `upgrade.php --non-interactive` |
| `destroy` | Delete containers **and volumes** (asks you to type the environment name). Snapshots are kept |

First time:

```powershell
./scripts/moodle.ps1 test setup      # installs, configures and saves the baseline (~2.5 min)
./scripts/moodle.ps1 sandbox up      # then explore http://localhost:8080
```

## Testing notes

- **Reset, don't clean up.** Start every run with `./scripts/moodle.ps1 test reset` (about 19 s). It restores the database **and** moodledata together. Tests do not need to delete what they created.
- **Run scheduled tasks explicitly.** Cron is off in test, so Moodle's task scripts refuse to run without `--force`:
  ```powershell
  ./scripts/moodle.ps1 test cli scheduled_task.php --execute='\core\task\completion_regular_task' --force
  ./scripts/moodle.ps1 test cli adhoc_task.php --execute --force
  ```
  Without `--force` they print `Cron is disabled. Use --force to override.` and exit 1.
- **Poll ad-hoc tasks, don't sleep.** After an action that queues work (for example forum notifications), run `adhoc_task.php --execute --force`, then poll for the expected state with a timeout. The baseline starts with an **empty** ad-hoc queue, so any queued task was caused by the test.
- **Email.** Moodle sends all mail to Mailpit. Tests can read it through `http://localhost:8090/_/mail/api/v1/messages` and clear it with `DELETE` on the same URL. Mailpit keeps messages in memory only, so they are not part of snapshots.
- **Web Service token access.** Web services are not yet enabled in the baseline. The next step adds a dedicated web service user, role and token to the baseline, so tests can create data through `/webservice/rest/server.php` instead of the UI.
- **Changing settings outside the UI** (`cli cfg.php ...`): run `cli purge_caches.php` afterwards, or Moodle may keep using cached values.
