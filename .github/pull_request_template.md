## What and why

<!-- What does this change, and why is it needed? Link the issue if there is one. -->

## How it was tested

- [ ] `ddev test` passes (Playwright + axe-core, desktop, tablet, mobile)
- [ ] New interactive behavior has keyboard support and a test
- [ ] `ddev seed` still runs cleanly on an existing site (idempotent)
- [ ] Configuration exported (`ddev drush config:export -y`) if config changed
- [ ] Screenshots attached or regenerated (`ddev screenshots`) for visual changes

## Checklist

- [ ] No secrets, `settings*.php`, `vendor/`, contrib code, `node_modules/` or `dist/` committed
- [ ] Docs updated (`docs/`, `CHANGELOG.md`) where behavior or setup changed
- [ ] Content stays honest: no invented clients, metrics or testimonials
