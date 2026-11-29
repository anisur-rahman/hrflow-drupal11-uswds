# Project status

Last updated: 2026-11-28 · Project path: `/Volumes/hrflow-drupal/hrflow-drupal11` (APFS) · Local URL: https://hrflow-drupal11.ddev.site

## Summary

| Phase | Status |
|---|---|
| 1. Audit | ✅ Complete (see IMPLEMENTATION-PLAN.md) |
| 2. Drupal 11 install and DDEV | ✅ Complete; clean install verified in a separate project |
| 3. USWDS theme | ✅ Complete |
| 4. Cinematic hero and transparent mega menu | ✅ Complete; footage is a generated placeholder |
| 5. Homepage | ✅ Complete (13 sections) |
| 6. Content model, Paragraphs, Media, Layout Builder, menus | ✅ Complete |
| 7. All 46 pages | ✅ Complete (62 nodes, about 17,800 words of unique content) |
| 8. Portfolio, Views, search, contact | ✅ Complete |
| 9. Testing | ✅ 156/156 automated tests pass locally, on a clean install and in GitHub Actions CI; manual accessibility testing outstanding |
| 10. Documentation and GitHub preparation | ✅ Docs complete; nothing committed beyond the baseline, nothing pushed |

## Phase 1: Audit

**Completed:** reviewed every file and the environment. Findings are recorded in IMPLEMENTATION-PLAN.md: exFAT project location, blocked `symfony/runtime` Composer plugin, thin page content, unstyled fields (no `field--name-*` classes), a white bar over the hero, missing Views, SEO, config sync and documentation.

**Commands:** `docker info`, `ddev version`, `ddev list`, `diskutil info`, file review.

## Phase 2: Install and DDEV

**Completed:**
- Copied the project from exFAT to APFS without the `._*` files, and normalized permissions.
- `git init` with a baseline commit of the original code.
- Fixed `composer.json`: `allow-plugins`, pinned constraints, `prefer-stable`, description and license. Added `composer.lock`.
- Added Metatag, Schema.org Metatag, Pathauto, Token, Redirect, Simple XML Sitemap and Honeypot.
- Rewrote `scripts/install.sh`: it requires `--new` or `--refresh`, guards against non-empty databases, sets the config sync directory, and enables all required modules including `search_node` (moved out of core Search in Drupal 11.4).

**Versions:** Drupal 11.4.14, Drush 13.8, Paragraphs 1.23, Webform 6.3.1, Metatag 2.2.7, Pathauto 1.16, Simple XML Sitemap 4.2.3, Honeypot 2.2.2, USWDS 3.14.0, Sass 1.108.

**Commands:** `ddev start`, `ddev composer require …`, `ddev composer install`, `bash scripts/install.sh --new`, `ddev snapshot --name pre-rebuild-20261128`.

## Phase 3: Theme

**Completed:**
- USWDS compiled from source with project tokens (`scss/_uswds-theme.scss`) and only the packages in use.
- Global styles in `scss/_hrflow.scss`.
- Own templates for html, page, field, block, menu block, region, node (default, landing, project, insight), paragraphs (base plus 13 bundle templates), menus, breadcrumb, pager, status messages and Views fields.
- USWDS form classes mapped in preprocess.
- Removed the duplicate skip link.

**Files:** `web/themes/custom/hrflow_uswds/**`.

## Phase 4: Hero and navigation

**Completed:**
- Original 10-second black-and-white loop rendered from `scripts/hero-footage/render.html`, encoded as 1080p MP4 (2.3 MB), WebM (1.5 MB) and 540p MP4 (0.6 MB), plus a poster.
- `hero-video` component: poster-first, fades in, reduced motion and Save-Data aware, pause/play toggle, pauses off screen.
- Transparent overlay header.
- `mega-menu` component with full keyboard support.
- All hero fields editable on the Home node.

## Phase 5: Homepage

Sections in the specified order:
- header and mega menu;
- hero;
- capabilities (seven practice areas);
- Drupal, AI, and Cloud and DevOps split sections;
- featured portfolio;
- technologies;
- engineering approach;
- why work with us;
- latest insights;
- consultation CTA;
- extended footer.

## Phase 6: Content model

- Six content types and two vocabularies.
- 14 section Paragraph types plus three nested item types.
- Image and video media, and three image styles.
- Layout Builder on Service and Solution (default layout plus overrides).
- Main menu (three levels) and footer menu (two levels), all editable.

See CONTENT-MODEL.md.

## Phase 7: Pages

- All 46 required pages have structured, page-specific content: an intro, deliverables, an engagement process, FAQs, related services and technologies.
- Company pages have their own sections (statistics using verifiable figures only, principles, a listing or form).
- Legal pages are clearly marked **Draft — requires business and legal review**.
- Additional content: 9 portfolio projects, 3 solutions and 4 more insights.

## Phase 8: Portfolio, Views, search, contact

- **Portfolio:** eight requested projects plus the Drupal 7 to 11 guide, written from each repository's README with the true status (working demonstration, reference runbook, proposed concept) and 10 screenshots from your repositories. **HRFlow Mobile has no public repository** and is presented as a proposed concept.
- **Views:** services (page, directory, featured), solutions, portfolio (listing, featured), insights (listing, latest), related services, related projects, technology directory, and search (`/search`, core search index).
- **Webform:** eight required fields, server-side validation with custom messages, Honeypot with time restriction, inline errors with a summary, inline confirmation, email handler (captured by Mailpit locally), 365-day purge.
- **SEO:** meta title and description, canonical URLs, Open Graph, Twitter cards, Organization, WebPage and Article JSON-LD, Pathauto patterns, `/home` → `/` redirect, XML sitemap.
- Starter content: the two invented "illustrative" projects were **unpublished**, not deleted.

## Phase 9: Testing

| Run | Result |
|---|---|
| Local site, Playwright (desktop, tablet, mobile) | 156 passed (twice, no flakes) |
| Clean install (throwaway project `hrflow-fresh-test2`) | 143 passed (before the sticky-header tests) |
| GitHub Actions CI, fresh install on Linux (run 46227567623) | 156 passed |
| Screenshots | 25 captured in `docs/screenshots/` |
| `install.sh --refresh` repeat | no content rewritten |
| `drush config:status` | no differences |
| Drupal error log after the rebuild | no new errors |

**Bugs found and fixed during testing:**
- Duplicate nav landmark and empty heading from the core menu block template.
- Heading-order gaps on listing pages.
- The status-message region was dropped by a "has text" check.
- Views exposed filters never rendered (array merge precedence).
- The Sections widget kept the old add mode.
- Search did not index project fields.
- Component YAML containing a comma.
- Process timeline numbers stacked; footer button text invisible; breadcrumb background lost to USWDS.
- **Clean install only:** blocks copied from the previous default theme stayed enabled.
- **Clean install only:** Layout Builder sections were duplicated on first enable.

## Phase 10: Documentation and GitHub

- Written: README, AGENTS, ARCHITECTURE, INSTALLATION, DESIGN-SYSTEM, CONTENT-MODEL, ACCESSIBILITY, TESTING, DEPLOYMENT, PROJECT-STATUS and IMPLEMENTATION-PLAN.
- `.gitignore` covers dependencies, scaffold files, settings, DDEV internals, build output and secrets.
- CI workflow updated.
- Exported configuration contains no secrets (checked).
- **Not done (needs approval):** committing the work (only the baseline commit exists), creating the GitHub repository `hrflow-drupal11-uswds`, pushing, and deploying.

## Change log

- 2026-11-28: sticky header on all pages (transparent over the hero, solid and compact after scrolling, admin-toolbar aware, anchor offset). 10 new tests; suite at 153 passing.

- 2026-11-29: published to GitHub (public). First CI run exposed a hero bug: a `<source>` skipped by its media query fires `error`, which hid the pause/play control on desktop and tablet. Fixed with a deterministic regression test; CI green (156 passed). README CI badge added.

## Open items and blockers

| Item | Owner | Notes |
|---|---|---|
| Professional hero footage | Business | The generated loop is a placeholder; see the replacement steps in DESIGN-SYSTEM.md. |
| Legal review | Business / counsel | Privacy Policy and Terms of Use contain bracketed items to confirm. |
| Manual accessibility testing | QA | Screen readers, zoom, forced colors, voice control (see ACCESSIBILITY.md). |
| Contact details | Business | No phone number, address or real email is published. `website@hrflow.example` is a placeholder for the site and notification email. |
| Production mail | DevOps | Configure SMTP only after approval. |
| Git commit and GitHub repository | Done | https://github.com/anisur-rahman/hrflow-drupal11-uswds (public) |
| Throwaway test projects | Owner | `hrflow-fresh-test` and `hrflow-fresh-test2` are stopped in `/Volumes/hrflow-drupal/`. Remove them with `ddev delete -O <name>` and delete the folders when no longer needed. |
| Original exFAT copy | Owner | `/Volumes/SANDISK SSD/drupal/hrflow-drupal11` is unchanged and now outdated. |
