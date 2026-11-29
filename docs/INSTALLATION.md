# Installation

Tested on an Apple Silicon MacBook Pro (arm64) with Docker Desktop 29.2, DDEV 1.25.1 and Node 25.

## Prerequisites

| Tool | Version | Check |
|---|---|---|
| Docker Desktop, OrbStack or Colima | current | `docker info` |
| DDEV | 1.24 or newer | `ddev version` |
| Node.js (host, for tests) | 20 or newer | `node --version` |
| Git | any | `git --version` |

PHP, Composer, Drush and MariaDB run inside DDEV; they do not need to be installed on the Mac.

### Disk format matters

Keep the project on an **APFS** (macOS) or ext4 (Linux) volume. **Do not use exFAT** (common on external SSDs): exFAT has no symlinks or Unix permissions, and macOS writes `._*` AppleDouble files beside every file. That breaks Mutagen sync of `vendor/` and `node_modules/.bin`, and Drupal's template discovery picks up the `._*.twig` files. On an exFAT drive, create an APFS volume or disk image and keep the project there:

```sh
diskutil info /Volumes/<drive> | grep Personality   # must not say ExFAT
```

## New installation

```sh
git clone <repository-url> hrflow-drupal11
cd hrflow-drupal11
bash scripts/install.sh --new
```

`--new` does the following:

1. `ddev start` (project `hrflow-drupal11`, PHP 8.3, nginx-fpm, MariaDB 10.11, Node 22)
2. `ddev composer install` (from `composer.lock`)
3. `npm ci && npm run build` for the theme, inside the web container
4. **Checks that the database is empty** and stops if it is not
5. `drush site:install standard`
6. Points `config_sync_directory` at `../config/sync`
7. Enables the required modules and the `hrflow_uswds` theme
8. Runs `scripts/seed.php`, which provisions the content model, content, menus, Views, Webform and SEO configuration
9. Rebuilds caches, runs cron (search index) and generates the XML sitemap

When it finishes:

```sh
ddev launch                # https://hrflow-drupal11.ddev.site
ddev drush user:login      # admin login link
ddev launch -m             # Mailpit: every email the site sends is captured here
```

## Refreshing an existing site

```sh
ddev snapshot --name before-refresh     # recommended
bash scripts/install.sh --refresh
```

Refresh is idempotent. It installs missing modules, corrects configuration and updates seed content **only where nobody has edited it since the last seed run**. It never drops the database or deletes nodes.

## Everyday commands

| Task | Command |
|---|---|
| Re-run provisioning (idempotent) | `ddev seed` |
| Build theme CSS (`--dev` for source maps) | `ddev theme-build` |
| Run the test suite | `ddev test` (arguments go to Playwright) |
| Recapture all page screenshots | `ddev screenshots` |
| Start / stop | `ddev start` / `ddev stop` |
| Drush | `ddev drush <command>` |
| Clear caches | `ddev drush cr` |
| Rebuild theme CSS | `ddev exec --dir /var/www/html/web/themes/custom/hrflow_uswds npm run build` (or `npm run build` on the host) |
| Development CSS with source maps | `npm run build:dev` |
| Export configuration | `ddev drush config:export -y` |
| Import configuration | `ddev drush config:import -y` |
| Reindex search | `ddev drush cron` |
| Regenerate sitemap | `ddev drush simple-sitemap:generate` |
| Database snapshot / restore | `ddev snapshot --name <name>` / `ddev snapshot restore <name>` |
| Tests | `cd web/themes/custom/hrflow_uswds && npm test` |

## Troubleshooting

| Symptom | Fix |
|---|---|
| `symfony/runtime contains a Composer plugin which is blocked` | Already allowed in `composer.json`; run `ddev composer install` again after pulling. |
| Pages unstyled | `npm run build` in the theme, then `ddev drush cr`. `dist/` is not committed. |
| Template change not visible | Mutagen may still be syncing; run `ddev mutagen sync && ddev drush cr`. |
| `/search` returns nothing | Run `ddev drush cron` to index content (core Search indexes on cron). |
| Playwright `Executable doesn't exist` | `npx playwright install chromium` in the theme directory. |
| Router port conflict with another DDEV project | DDEV shares one router; projects coexist as long as names differ. |
| Mail not delivered | By design: DDEV routes all mail to Mailpit. Configure SMTP only in production (see DEPLOYMENT.md). |
