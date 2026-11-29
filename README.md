# HRFlow Technologies — Drupal 11 + USWDS

[![Drupal site](https://github.com/anisur-rahman/hrflow-drupal11-uswds/actions/workflows/site.yml/badge.svg?branch=main)](https://github.com/anisur-rahman/hrflow-drupal11-uswds/actions/workflows/site.yml)

Enterprise IT consulting website for HRFlow Technologies, built as a native **Drupal 11** site with a custom **USWDS 3** theme, **Single Directory Components**, **Paragraphs**, **Layout Builder**, **Views**, **Media**, **Webform** and a cinematic, black-and-white hero video. It runs locally in **DDEV** on Docker and is covered by **Playwright** and **axe-core** tests at desktop, tablet and mobile sizes.

![Home page](docs/screenshots/home-desktop.png)

| | |
|---|---|
| Drupal | 11.4 (Composer, Drush 13) |
| PHP / database | PHP 8.3, MariaDB 10.11 (DDEV) |
| Front end | Custom `hrflow_uswds` theme: USWDS 3.14 compiled from source, Twig, 14 SDC components, vanilla JS Drupal behaviors |
| Content | 46 required pages + 9 portfolio projects, 3 solutions, 4 more insights (62 nodes) |
| Tests | 156 Playwright tests (desktop, tablet, mobile) incl. axe-core WCAG 2.2 AA scans, run in GitHub Actions on every push |

## Quick start

Requirements: Docker Desktop (or OrbStack/Colima), DDEV ≥ 1.24, Node 20+ for running tests on the host. The project must live on an APFS/ext4 volume, **not exFAT** (see [INSTALLATION.md](INSTALLATION.md)).

```sh
git clone <repository-url> hrflow-drupal11 && cd hrflow-drupal11
bash scripts/install.sh --new      # empty database only; refuses to touch an existing one
ddev launch                        # https://hrflow-drupal11.ddev.site
ddev drush user:login              # one-time admin login link
```

Run the tests:

```sh
cd web/themes/custom/hrflow_uswds
npx playwright install chromium
npm test                           # 156 tests
npm run screenshots                # refresh docs/screenshots (representative pages, 3 viewports)
cd ../../../.. && node scripts/capture-pages.mjs   # all pages → docs/SCREENSHOTS.md gallery
```

## What's where

| Path | Purpose |
|---|---|
| `scripts/install.sh` | One-command install (`--new`) or idempotent re-provisioning (`--refresh`) |
| `scripts/seed.php` | Provisions content types, Paragraphs, taxonomies, Views, Webform, menus, SEO and seed content |
| `seed/content/*.json` | Page content (one file per area); `seed/pages.json` is the 46-page inventory |
| `config/sync/` | Exported Drupal configuration (635 files) |
| `web/themes/custom/hrflow_uswds/` | Theme: `scss/`, `components/` (SDC), `templates/`, `js/`, `tests/` |
| `scripts/hero-footage/` | Reproducible renderer and encoder for the generated hero loop |
| `docs/screenshots/` | Reference screenshots (desktop, tablet, mobile) |

## Documentation

- [docs/SCREENSHOTS.md](docs/SCREENSHOTS.md) — screenshots of all 65 pages (desktop and mobile)
- [INSTALLATION.md](INSTALLATION.md) — local setup, commands, troubleshooting
- [ARCHITECTURE.md](ARCHITECTURE.md) — system design and diagrams
- [DESIGN-SYSTEM.md](DESIGN-SYSTEM.md) — USWDS tokens, typography, components, hero
- [CONTENT-MODEL.md](CONTENT-MODEL.md) — content types, Paragraphs, Views, editor guide
- [ACCESSIBILITY.md](ACCESSIBILITY.md) — WCAG 2.2 AA approach, results, manual testing still required
- [TESTING.md](TESTING.md) — test suite, coverage and how to extend it
- [DEPLOYMENT.md](DEPLOYMENT.md) — production checklist and deployment workflow
- [PROJECT-STATUS.md](PROJECT-STATUS.md) — phase-by-phase status, results and open items
- [IMPLEMENTATION-PLAN.md](IMPLEMENTATION-PLAN.md) — audit findings and plan
- [AGENTS.md](AGENTS.md) — conventions for developers and AI coding agents

## Important notes

- **Hero footage is a generated placeholder.** The loop in `web/themes/custom/hrflow_uswds/videos/` is original abstract footage rendered by `scripts/hero-footage/`. Replace it with licensed footage through **Content → Home → Edit** (see [DESIGN-SYSTEM.md](DESIGN-SYSTEM.md#replacing-the-hero-footage)).
- **Legal pages are drafts.** Privacy Policy, Terms of Use and Accessibility Statement carry a visible "Draft — requires review" notice and bracketed items to confirm.
- **Portfolio entries describe public repositories honestly**: each is labelled as a working demonstration, reference runbook or proposed concept. No client names, testimonials or metrics are invented.
- This is a private company website. It does not use the U.S. government banner or seals.
