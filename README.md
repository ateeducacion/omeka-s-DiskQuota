# DiskQuota Module for Omeka S

[![codecov](https://codecov.io/gh/ateeducacion/omeka-s-DiskQuota/branch/main/graph/badge.svg)](https://codecov.io/gh/ateeducacion/omeka-s-DiskQuota)

<a href="https://ateeducacion.github.io/omeka-s-playground/?blueprint=https%3A%2F%2Fraw.githubusercontent.com%2Fateeducacion%2Fomeka-s-DiskQuota%2Frefs%2Fheads%2Fmain%2Fblueprint.json">
  <img src="https://raw.githubusercontent.com/ateeducacion/omeka-s-DiskQuota/refs/heads/main/.github/assets/playground-preview-button.svg" alt="Try DiskQuota in your browser" width="224">
</a><br>
<small><a href="https://ateeducacion.github.io/omeka-s-playground/?blueprint=https%3A%2F%2Fraw.githubusercontent.com%2Fateeducacion%2Fomeka-s-DiskQuota%2Frefs%2Fheads%2Fmain%2Fblueprint.json">Try in your browser</a></small>

![Screenshot of the module](https://raw.githubusercontent.com/ateeducacion/omeka-s-DiskQuota/refs/heads/main/.github/assets/screenshot1.png)

DiskQuota lets administrators set and enforce per-user and per-site storage limits in Omeka S. It tracks usage and blocks uploads that would exceed configured quotas.

## Features

- Set max storage per user and per site
- Track current storage usage per user/site
- Block uploads that exceed quota
- Admin UI for viewing and managing quotas

## Quick Start (Docker)

- Requirements: Docker Desktop 4+, Make
- Start stack: `make up` then open `http://localhost:8080`
- Stop stack: `make down`

This dev stack uses `erseco/alpine-omeka-s:4.2` (service `omeka`). Your module is mounted at `/var/www/html/volume/modules/DiskQuota`.
It stores the data in a SQLite file in the `omekas_data` volume, so there is no database service. SQLite support is experimental and for development only.
`blueprint.json` is the same file as the Omeka S Playground: on the first start it installs Omeka S from its `install` block (title, locale, timezone, administrator), and on every start it applies the rest (users, this module, the demo site, sample items).
To start again from scratch, run `make clean`.

### Sample Data

`blueprint.json` creates an item set and six sample items with one media file each (images and an audio file), in Docker and in the Playground alike. Existing items (matched by title) are not created again.

Users created automatically (from `blueprint.json`; the administrator comes from `install.admin`), all with password `password`:
- `admin@example.com` (global_admin)
- `editor@example.com` (editor)
- `author@example.com` (author)

### Useful Make Targets

- `make up` / `make upd`: Run in foreground/background
- `make down` / `make clean`: Stop, optionally remove volumes
- `make logs` / `make ps`: Tail logs, show status
- `make shell`: Shell into the `omeka` container
- `make enable-module`: Enable DiskQuota inside Omeka S
- `make test`: Run PHPUnit tests
- `make test-coverage`: Generate `coverage.xml` and require at least 90% line coverage (PCOV or Xdebug required)
- `make package VERSION=x.y.z`: Build a distributable ZIP

Run `make help` to see all targets.

## Manual Installation

1. Download the latest release from the GitHub releases page
2. Extract the ZIP into your Omeka S `modules` directory as `DiskQuota/`
3. In Omeka S admin, go to Modules and click Install on DiskQuota

See the official docs for [Installing a module](http://omeka.org/s/docs/user-manual/modules/#installing-modules).

## Usage

1. In the admin panel, set user quotas:
   - Go to Users → select a user → User Settings tab
   - Set the desired quota in megabytes (MB)
2. Set site quotas:
   - Go to a Site’s admin → Site admin tab
   - Set the desired quota in megabytes (MB)
3. Use `0` for unlimited.

Uploads that exceed the configured quota are blocked. Site usage counts original media only for items assigned to the site. Attaching an item set does not add its items to the site's usage. Uploads to an item assigned to multiple sites must fit every site's quota.

### omeka-s-cli commands

With an [omeka-s-cli](https://github.com/GhentCDH/Omeka-S-Cli) release that supports extension commands,
an active DiskQuota module adds these commands. The module declares them under `omeka_s_cli` in
`config/module.config.php`; only omeka-s-cli loads them.

| Command | What it does |
|---|---|
| `disk-quota:report [--user <id\|email>] [--site <id\|slug>]` | Usage, quota (bytes, `0` = unlimited) and whether it is exceeded, for every user and site or only the ones given (`--json`, `--csv`); the table adds MB columns |
| `disk-quota:set (--user <id\|email> \| --site <id\|slug> \| --default-user \| --default-site) <megabytes>` | Set a quota in whole MB, `0` for unlimited; exactly one target |

Data goes to standard output and messages to standard error:

```bash
omeka-s-cli disk-quota:report --json | jq '.[] | select(.exceeded)'
omeka-s-cli disk-quota:set --user editor@example.org 500
omeka-s-cli disk-quota:set --default-site 2000
```

`--skip-extensions` (or `OMEKA_S_CLI_SKIP_EXTENSIONS=1`) makes omeka-s-cli ignore these commands.

## Coverage

CI installs dependencies from `composer.lock`, runs PHPUnit with PCOV, and fails below 90% line coverage across `Module.php` and `src/`. The SQLite regression tests require `pdo_sqlite` and exercise the actual site membership queries. Codecov receives the Clover report using GitHub OIDC authentication, with no upload token required. Both project and patch coverage targets are 90%.

To run the same coverage check locally after `composer install`:

```sh
make test-coverage
# With Xdebug instead of PCOV:
XDEBUG_MODE=coverage make test-coverage
```

## Requirements

- Omeka S 4.x or later
- PHP 8.3+ (module and tests)

> Omeka S checks `omeka_version_constraint` when it discovers a module, but it does
> not check the module's PHP requirement when installing from a ZIP. Upgrade PHP
> before installing or activating this module.

## License

Published under the [GNU GPLv3](LICENSE).
