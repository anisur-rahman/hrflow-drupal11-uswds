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

Requirements: Docker Desktop (or OrbStack/Colima), DDEV ≥ 1.24, and Node 20+ for running tests on the host. The project must live on an APFS/ext4 volume, **not exFAT** (see [docs/INSTALLATION.md](docs/INSTALLATION.md)).

```sh
git clone https://github.com/anisur-rahman/hrflow-drupal11-uswds.git hrflow-drupal11
cd hrflow-drupal11
bash scripts/install.sh --new      # empty database only; refuses to touch an existing one
ddev launch                        # https://hrflow-drupal11.ddev.site
ddev drush user:login              # one-time admin login link
```

### Everyday commands

| Command | What it does |
|---|---|
| `ddev seed` | Re-run the idempotent provisioning (content model, menus, Views, seed content) |
| `ddev theme-build [--dev]` | Compile USWDS + Sass (`--dev` adds source maps) |
| `ddev test [args]` | Run the Playwright and axe-core suite (156 tests); arguments go to Playwright |
| `ddev screenshots` | Recapture all 65 pages into [docs/SCREENSHOTS.md](docs/SCREENSHOTS.md) |
| `ddev drush config:export -y` | Export configuration to `config/sync/` |

## Project structure

```
hrflow-drupal11-uswds/
├── README.md                   You are here
├── AGENTS.md                   Conventions for developers and AI coding agents
├── CHANGELOG.md                Notable changes
├── CONTRIBUTING.md             Workflow, branch and pull request checklist
├── SECURITY.md                 How to report a vulnerability
├── composer.json / .lock       Drupal 11 core, contrib modules, Drush
│
├── .ddev/
│   ├── config.yaml             PHP 8.3, nginx-fpm, MariaDB 10.11, Node 22
│   └── commands/               ddev seed · theme-build · test · screenshots
├── .github/
│   ├── workflows/site.yml      CI: lint → fresh install → idempotency → config → Playwright
│   ├── ISSUE_TEMPLATE/         Bug report and feature request forms
│   ├── pull_request_template.md
│   └── dependabot.yml          Composer, npm and Actions updates
│
├── config/sync/                Exported Drupal configuration (source of truth for config)
├── docs/                       Documentation index, guides and screenshots
│   ├── README.md               Documentation index
│   ├── INSTALLATION.md  ARCHITECTURE.md  DESIGN-SYSTEM.md  CONTENT-MODEL.md
│   ├── ACCESSIBILITY.md  TESTING.md  DEPLOYMENT.md
│   ├── PROJECT-STATUS.md  IMPLEMENTATION-PLAN.md
│   ├── SCREENSHOTS.md          Gallery of all 65 pages
│   └── screenshots/            Reference captures (desktop, tablet, mobile, all pages)
│
├── scripts/
│   ├── install.sh              --new (empty database) or --refresh (idempotent)
│   ├── seed.php                Provisions content model, Views, Webform, menus, SEO, content
│   ├── capture-pages.mjs       Full-site screenshot gallery
│   └── hero-footage/           Renderer and encoder for the generated hero loop
├── seed/
│   ├── pages.json              The 46 required pages (inventory checked by seed and tests)
│   ├── content/*.json          Page content, one file per area, plus taxonomy.json
│   └── media/projects/         Portfolio screenshots from the public repositories
│
└── web/                        Drupal docroot (core and contrib are Composer-managed, not committed)
    └── themes/custom/hrflow_uswds/
        ├── hrflow_uswds.info.yml · .libraries.yml · .theme (preprocess → component props)
        ├── components/         14 Single Directory Components (yml · twig · css · js)
        ├── templates/          layout/ content/ paragraphs/ navigation/ views/ misc/
        ├── scss/               _uswds-theme.scss (tokens) · _hrflow.scss · site.scss
        ├── js/site.js          Reveal-on-scroll behavior
        ├── images/ videos/     Section imagery, hero poster and loop renditions
        ├── tests/              Playwright + axe-core specs
        ├── build.mjs           Sass build → dist/ (not committed)
        └── playwright.config.mjs
```

## Documentation

Start at the [documentation index](docs/README.md).

| Guide | Covers |
|---|---|
| [Installation](docs/INSTALLATION.md) | Local setup, commands, troubleshooting |
| [Architecture](docs/ARCHITECTURE.md) | System design, diagrams and key decisions |
| [Design system](docs/DESIGN-SYSTEM.md) | USWDS tokens, typography, components, cinematic hero |
| [Content model](docs/CONTENT-MODEL.md) | Content types, Paragraphs, Views, editor guide |
| [Accessibility](docs/ACCESSIBILITY.md) | WCAG 2.2 AA approach, results, manual testing still required |
| [Testing](docs/TESTING.md) | Test suite, coverage, how to extend it |
| [Deployment](docs/DEPLOYMENT.md) | Production checklist and deployment workflow |
| [Project status](docs/PROJECT-STATUS.md) | Phase-by-phase status, results and open items |
| [Screenshots](docs/SCREENSHOTS.md) | All 65 pages, desktop and mobile |

## Important notes

- **Hero footage is a generated placeholder.** The loop in `web/themes/custom/hrflow_uswds/videos/` is original abstract footage rendered by `scripts/hero-footage/`. Replace it with licensed footage through **Content → Home → Edit** (see [Replacing the hero footage](docs/DESIGN-SYSTEM.md#replacing-the-hero-footage)).
- **Legal pages are drafts.** Privacy Policy, Terms of Use and Accessibility Statement carry a visible "Draft — requires review" notice and bracketed items to confirm.
- **Portfolio entries describe public repositories honestly**: each is labelled as a working demonstration, reference runbook or proposed concept. No client names, testimonials or metrics are invented.
- This is a private company website. It does not use the U.S. government banner or seals.
