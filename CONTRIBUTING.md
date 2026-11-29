# Contributing

Thanks for helping improve the HRFlow Technologies site. This is a native Drupal 11 site; please read [AGENTS.md](AGENTS.md) for the conventions that keep it that way.

## Set up

Follow [docs/INSTALLATION.md](docs/INSTALLATION.md). In short:

```sh
bash scripts/install.sh --new     # empty database only
ddev launch
```

## Workflow

1. Create a branch from `main`: `feature/<short-name>`, `fix/<short-name>` or `docs/<short-name>`.
2. Make the change where it belongs:

   | Change | Where |
   |---|---|
   | Markup and styles | `web/themes/custom/hrflow_uswds/` (components, templates, scss) |
   | Content model, Views, menus, Webform, SEO | `scripts/seed.php` (keep it idempotent) |
   | Seed content | `seed/content/*.json` |
   | Documentation | `docs/`, `README.md`, `CHANGELOG.md` |

3. Verify:

   ```sh
   ddev theme-build                 # if you changed SCSS
   ddev seed                        # if you changed the seed; run it twice to prove idempotency
   ddev test                        # Playwright + axe-core at three viewports
   ddev drush config:export -y      # if configuration changed; commit config/sync
   ```

4. Commit in small, focused commits with an imperative subject line (for example "Fix hero control on desktop").
5. Open a pull request. The template lists what reviewers check. CI must be green.

## Branch protection

`main` is protected:

- Force pushes and branch deletion are blocked.
- Pull requests need the **`acceptance`** CI check (fresh install, idempotency, config and Playwright + axe) to pass on a branch that is up to date with `main`.
- History must stay linear (squash or rebase merges), and review conversations must be resolved before merging.
- Repository administrators can still push small changes directly; everything else goes through a pull request.

## Standards

- **Accessibility:** WCAG 2.2 AA. One h1 per page, no skipped heading levels, keyboard support and a test for every interactive pattern, and visible focus. `ddev test` runs axe on every viewport.
- **PHP:** Drupal coding standards, typed functions and docblocks. Preprocess builds component props; Twig stays presentational.
- **JavaScript:** Drupal behaviors with `once()`, no frameworks, and respect for `prefers-reduced-motion`.
- **CSS:** USWDS tokens through the `--hr-*` custom properties and `units()`; square corners; black-and-white palette.
- **Content:** describe real work honestly. No invented clients, testimonials, metrics or outcomes.
- **Safety:** never reset or drop an existing database, and never commit secrets, `settings*.php`, `vendor/`, contrib code, `node_modules/` or `dist/`.

## Reporting issues

Use the issue forms for bugs and feature requests. Report security vulnerabilities privately; see [SECURITY.md](SECURITY.md).
