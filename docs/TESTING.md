# Testing

Playwright with `@axe-core/playwright`, in `web/themes/custom/hrflow_uswds/tests/`. Every spec runs against a live Drupal site (DDEV by default).

```sh
cd web/themes/custom/hrflow_uswds
npm ci
npx playwright install chromium
npm test                                   # all functional and accessibility tests
npx playwright test tests/hero.spec.mjs    # one file
npx playwright test --project=mobile       # one viewport
npm run screenshots                        # refresh docs/screenshots/*.png
npx playwright show-report                 # HTML report of the last run
```

| Variable | Default | Purpose |
|---|---|---|
| `HRFLOW_BASE_URL` | `https://hrflow-drupal11.ddev.site` | Site under test |
| `HRFLOW_MAILPIT_URL` | `https://hrflow-drupal11.ddev.site:8026` | Mailpit API used to confirm the email from the contact form |
| `HRFLOW_PROJECT_DIR` | this checkout | DDEV project directory used to generate one-time admin login links (`ddev drush user:login`) |

## Projects (viewports)

| Project | Viewport | Notes |
|---|---|---|
| `desktop` | 1440×900 | Mega menu, all-page, Views, SEO, links and admin tests run here |
| `tablet` | 834×1112, touch | Compact navigation |
| `mobile` | 390×844, touch, mobile | Compact navigation, reflow |

## Coverage

| Spec | What it verifies |
|---|---|
| `pages.spec.mjs` | Each of the 46 pages returns 200 with exactly one h1 that matches its title, a site title, a meta description, a canonical link and the skip link, has more than 80 words of main content, and logs no console errors. Page content is unique, and no government banner is present. |
| `hero.spec.mjs` | Headline, supporting text and CTA targets; the header is absolutely positioned over the hero; the next section continues the dark background; muted, looping autoplay; keyboard pause and resume; reduced motion keeps the poster; no layout shift (CLS < 0.05); full width and full viewport height without horizontal scroll (all viewports) |
| `navigation.spec.mjs` | Mega menu keyboard opening, `aria-expanded`, the seven practice-area columns, Escape and focus return, a single open panel, click-outside closing, navigation into a service, skip link and visible focus (desktop); compact menu toggle, Escape and no horizontal scroll on six page types (tablet and mobile) |
| `sticky-header.spec.mjs` | The header stays pinned at the top and turns solid after scrolling (home and a service page), returns to its initial state at the top, does not cover `#capabilities` after the hero link is used, and the mega menu works after scrolling |
| `forms.spec.mjs` | All eight fields and the consent checkbox; server-side validation with an alert summary, field messages and `aria-invalid`; a valid submission shows the confirmation and the email arrives in Mailpit |
| `views.spec.mjs` | Services directory pager and filters (area, keyword); portfolio filters (status, technology); home featured projects, latest insights and capabilities; insights sorted newest first with the type filter; related projects, related services and the side navigation current item; technology directory grouping; search results and the empty state |
| `seo.spec.mjs` | Open Graph tags, canonical URL, Organization and Article JSON-LD, sitemap entries, `/home` → `/` 301 |
| `links.spec.mjs` | Crawls every internal link on the 46 pages (more than 60 unique URLs) and fails on any 4xx/5xx |
| `admin.spec.mjs` | Paragraph section types offered on the service form; Layout Builder for services; the home hero editable through fields; menu, View, media, Webform results and taxonomy admin pages load |
| `accessibility.spec.mjs` | axe-core on 15 representative pages and on the contact form in its error state, at three viewports |
| `screenshots.spec.mjs` | Captures 25 reference screenshots (not part of `npm test`) |

## Latest results (2026-11-28)

- Local DDEV site (`hrflow-drupal11`): **153 passed, 0 failed** (after adding the sticky header). The other combinations are viewport-specific skips. Screenshot run: 25 passed.
- Clean install in a separate throwaway DDEV project with an empty database (`install.sh --new`): the first run found two bugs that only appear on new installs. Blocks copied from the previous default theme were not being disabled, and Layout Builder sections were duplicated. Both are fixed in `scripts/seed.php`. A second throwaway project installed from scratch with the fixed scripts: **143 passed, 0 failed**.
- `install.sh --refresh` run on an already provisioned site rewrote no content (idempotent).
- GitHub Actions (fresh install on Ubuntu): **156 passed, 0 failed**. The first CI run found a timing-dependent hero bug that local runs had missed; see the regression test "a skipped source does not hide the video control".

Other checks:

| Check | Command | Result |
|---|---|---|
| PHP syntax | `ddev exec php -l scripts/seed.php web/themes/custom/hrflow_uswds/hrflow_uswds.theme` | no errors |
| Component YAML | `python3 -c "import yaml;…"` over `components/*/*.component.yml` | valid |
| Drupal log | `ddev drush watchdog:show --severity=Error` | no errors after the rebuild |
| Production CSS build | `npm run build` | `dist/css/hrflow.css` 221 KiB (compressed) |
| Idempotency | `bash scripts/install.sh --refresh` twice | no content rewritten on the second run |

## Writing new tests

- Prefer role and label locators (`getByRole`, `getByLabel`); they double as accessibility checks.
- Use `only(test, 'desktop')` from `helpers.mjs` for viewport-specific suites.
- USWDS checkboxes hide the native input; click the visible `label.usa-checkbox__label`.
- Honeypot rejects forms submitted within 3 seconds of loading; wait before submitting.
- Run `ddev drush cron` after creating content that search tests rely on.
