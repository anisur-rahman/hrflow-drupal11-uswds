# AGENTS.md

Guidance for developers and AI coding agents working in this repository.

## Ground rules

- This is a **native Drupal 11** site. Do not add React, Vue, Nuxt, Bootstrap or Tailwind to the front end.
- **Never drop, reset or re-install an existing database** without explicit approval from the owner. `scripts/install.sh --new` refuses to run on a non-empty database; keep it that way. Take `ddev snapshot` before risky changes.
- Do not push, deploy or publish without approval. Do not commit secrets, `settings*.php`, `vendor/`, contrib code, `node_modules/` or `dist/`.
- Keep the project on an APFS/ext4 volume, not exFAT.
- Do not invent client names, testimonials, metrics or project outcomes. Portfolio status must match the repository's real state.
- Keep this a private company site: no U.S. government banner, seals or agency-styled claims.

## Where things live

| Change | Edit | Then |
|---|---|---|
| Styles, tokens | `web/themes/custom/hrflow_uswds/scss/` or `components/*/*.css` | `npm run build` (for SCSS), `ddev drush cr` |
| Markup | `components/*/*.twig` or `templates/**` | `ddev drush cr` |
| Entity → props mapping | `hrflow_uswds.theme` | `ddev drush cr` |
| Content model, Views, Webform, menus, SEO config | `scripts/seed.php` (keep it idempotent) | `ddev drush php:script scripts/seed.php`, then `ddev drush config:export -y` |
| Seed content | `seed/content/*.json` | Re-run the seed. Only nodes unedited since the last seed are updated. |
| Tests | `web/themes/custom/hrflow_uswds/tests/` | `npm test` |

## Conventions

- **Components:** one directory per SDC with `*.component.yml` (schema with titles and types for every prop), `*.twig`, optional `*.css`/`*.js`. Props are plain strings, booleans and arrays; build them in preprocess, not in Twig. Quote YAML strings that contain commas.
- **JavaScript:** Drupal behaviors with `once()`, no frameworks, and respect `prefers-reduced-motion`.
- **CSS:** use the `--hr-*` custom properties and USWDS `units()`. Square corners. Dark sections use the `.section--dark` / `.section--ink` modifiers.
- **Accessibility:** one h1 per page; never skip heading levels; any new interactive pattern needs keyboard support and a Playwright test; `npm test` must stay green (axe runs in every viewport).
- **Seed safety:** create when missing and update only when unchanged. Use `hrflow_seedable()` for nodes, version markers (third-party settings or state) for configuration, and deterministic UUIDs for menu links.
- **Coding standards:** Drupal coding standards for PHP (typed functions, docblocks), Twig without logic beyond presentation.

## Verify before declaring done

```sh
ddev exec php -l scripts/seed.php web/themes/custom/hrflow_uswds/hrflow_uswds.theme
ddev drush php:script scripts/seed.php && ddev drush cr
ddev drush watchdog:show --severity=Error --count=20
cd web/themes/custom/hrflow_uswds && npm run build && npm test
ddev drush config:export -y && git diff --stat config/sync
```

Update PROJECT-STATUS.md with what changed, what was tested and anything still open.
