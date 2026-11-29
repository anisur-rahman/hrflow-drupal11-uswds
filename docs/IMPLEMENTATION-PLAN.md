# Implementation plan

HRFlow Technologies website: Drupal 11, USWDS 3, DDEV. This plan was written after a Phase 1 audit of the inherited project on 2026-11-28. Progress is tracked in [PROJECT-STATUS.md](PROJECT-STATUS.md).

## Audit summary

### Environment

| Item | Finding | Action |
|---|---|---|
| Project location | The original tree was on an exFAT volume (`/Volumes/SANDISK SSD`). exFAT has no symlinks or POSIX permissions, and macOS writes `._*` AppleDouble files next to every file. Mutagen sync, npm `.bin` links and Drupal's template discovery are all affected. | Moved to the APFS volume `/Volumes/hrflow-drupal/hrflow-drupal11`. The original copy is unchanged. |
| Docker / DDEV | Docker Desktop 29.2.1 and DDEV 1.25.1 on arm64 work. Another DDEV project (`hrflow-ai-drupal`) shares the router. | The project name `hrflow-drupal11` does not collide with it. |
| Composer | Drupal 11.4 requires the `symfony/runtime` Composer plugin, which `allow-plugins` blocked, so installation failed. There was no lockfile. | Allowed the plugin, pinned constraints and committed `composer.lock`. |

### Code

| Area | Finding |
|---|---|
| Theme | `base theme: false` means core field templates print no `field--name-*` classes, so many SCSS rules never matched. The prebuilt `uswds.min.css` and a separate Sass build were both loaded, which duplicated CSS. No USWDS settings were applied, so headings used the system sans-serif font and cards used Merriweather. |
| Homepage | An empty `tasks` region wrapper added a white 5.5rem bar above the hero. The transparent header therefore showed white text on white. Core's `html.html.twig` added a second skip link. |
| Content | Each of the 46 pages had one heading and one paragraph (about 40 words). |
| Portfolio | Two invented "illustrative" projects, with no structured fields. |
| Content model | Technologies was a free-text field. FAQ, process and statistics used "one per line" text conventions. |
| Views | Only two simple listings, with no pager, filters or search View. |
| Contact | Four fields, no phone, service, budget or consent, and no spam protection. |
| SEO | Only a meta description from a preprocess hook. No sitemap, canonical URLs, Open Graph, structured data or redirects. `/home` duplicated the front page. |
| Seed | It enabled Layout Builder before block plugin caches were cleared, which caused 30 warnings. It also used an invalid permission (`update any video media`). |
| Search | Drupal 11.4 Standard no longer creates `search.page.node_search`, so `/search/node` returned 404. |
| Config | No `config/sync`. All configuration lived only in the seed script. |
| Tests | Desktop Chromium only, with no screenshots. 54 of 55 passed on the first run. The contact form test failed. |
| Docs | Only a README existed. |

## Architecture decisions

1. **Theme**: keep the custom `hrflow_uswds` theme without a base theme. Add its own `html`, `field`, form-element and region templates. Compile USWDS from source through `@use "uswds" with (...)` settings: Public Sans, the black-and-white palette and USWDS spacing tokens. This produces one stylesheet with no duplicated CSS.
2. **Components**: each SDC keeps its schema, Twig and, where needed, component CSS and JS, which Drupal attaches automatically. Cards share one `card` base with variants instead of three copies.
3. **Content model**: the seed provisions the model. Configuration is then exported to `config/sync` so it can be reviewed and deployed. Technologies and service areas become taxonomies. FAQ items, process steps and statistics become nested paragraph types.
4. **Content**: the seed content moves to `seed/content/*.json`, one file per area. Each page has a structured body, deliverables, process, FAQ and technologies. Portfolio entries describe your public repositories and state their real status: demo, reference runbook, or proposed concept.
5. **Hero**: original abstract black-and-white footage, rendered procedurally and encoded as MP4 and WebM, with a mobile rendition and a poster. It is imported into the Media Library so editors can replace it. It is clearly identified as generated placeholder footage in the media name and documentation.
6. **Views**: services directory, featured services, portfolio, featured projects, insights, latest articles, related services, related projects, technology categories, and a search page using core Search.
7. **SEO**: Metatag (with Open Graph), Schema.org Metatag, Pathauto, Redirect and Simple XML Sitemap.
8. **Contact**: a Webform with the eight required fields, Honeypot and time restriction, inline error messages, an email handler (DDEV routes mail to Mailpit) and an inline confirmation.
9. **Safety**: the seed is idempotent and never deletes content. It only unpublishes the invented starter projects. A database snapshot was taken before the rebuild (`ddev snapshot restore pre-rebuild-20261128`).

## Phases

| Phase | Scope |
|---|---|
| 1 | Audit (this document) |
| 2 | Composer, DDEV and Drupal install, and the baseline test run |
| 3 | USWDS source build, design tokens, base templates |
| 4 | Cinematic hero (footage, component, controls), transparent header, mega menu |
| 5 | Homepage sections 1–13 |
| 6 | Content types, taxonomies, Paragraphs, Media, Layout Builder, menus |
| 7 | All 46 pages with unique structured content |
| 8 | Portfolio, Views, search, contact Webform, SEO modules |
| 9 | Playwright at desktop, tablet and mobile sizes, axe, link check, screenshots |
| 10 | Documentation, config export, GitHub preparation (no push without approval) |
