# Changelog

Notable changes to this project. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [Unreleased]

### Added
- Repository structure: reference documentation moved to `docs/` with an index (`docs/README.md`); `CONTRIBUTING.md`, `SECURITY.md` and this changelog at the root.
- DDEV commands: `ddev seed`, `ddev theme-build [--dev]`, `ddev test`, `ddev screenshots`.
- GitHub issue forms, a pull request template and Dependabot (Composer, npm, Actions).
- CI status badge in the README.
- Branch protection on `main`: no force pushes or deletion; the `acceptance` check is required; linear history.

## 2026-11-29

### Fixed
- The hero's pause/play control could be hidden on desktop and tablet while the video played. A `<source>` skipped by its media query fires `error`, which was mistaken for a playback failure. A deterministic regression test was added. Found by the first CI run.

### Added
- Published to GitHub (public); CI green with 156 Playwright and axe-core tests.
- Screenshot gallery of all 65 pages (`docs/SCREENSHOTS.md`, `scripts/capture-pages.mjs`).

### Changed
- About page statistics: 35 service and practice pages (previously misstated as 37).

## 2026-11-28

### Added
- Sticky header on every page: transparent over the hero, solid and compact after scrolling, aware of the admin toolbar, with anchor offset.
- Complete rebuild of the site: USWDS 3.14 compiled from source, 14 Single Directory Components, the cinematic hero with generated placeholder footage, the content model (6 content types, 17 Paragraph types, Layout Builder, taxonomies, media), 8 Views, the consultation Webform, SEO configuration, 62 seeded pages including all 46 required pages, the portfolio from the public repositories, Playwright and axe-core tests, and documentation.

### Fixed
- Composer install blocked by the `symfony/runtime` plugin; missing `search_node` module on Drupal 11.4; the white bar over the hero; unstyled fields; clean-install bugs (stale theme blocks, duplicated Layout Builder sections).

### Changed
- The project moved from an exFAT volume to APFS.

## Baseline

- Imported the original project for review (commit `1842168`).
