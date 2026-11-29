# Deployment

Nothing has been deployed or pushed. This guide prepares the project for a production host such as Acquia Cloud, Pantheon, Platform.sh or containers on AWS.

## Build artifact

```sh
composer install --no-dev --optimize-autoloader
cd web/themes/custom/hrflow_uswds && npm ci && npm run build   # produces dist/ (not committed)
```

Deploy the repository with `vendor/`, `web/core`, contrib modules and `dist/` built by CI rather than committed.

## Configuration workflow

1. Change configuration locally in the Drupal UI.
2. `ddev drush config:export -y`, review the diff in `config/sync`, then commit.
3. On deploy:

```sh
drush deploy        # updatedb, config:import, cache:rebuild, deploy hooks
drush cron
drush simple-sitemap:generate
```

**Configuration export does not include content.** Nodes, paragraphs, media, menu links (`menu_link_content`), taxonomy terms, redirects and webform submissions are content entities. For the first production launch, choose one approach:

- **Seed on first install:** run `drush site:install --existing-config` and then `drush php:script scripts/seed.php`. The seed recreates terms, media, nodes and menus from `seed/`.
- **Database and files migration:** copy a reviewed staging database and `sites/default/files` to production.

After launch, treat production content as the source of truth and never re-seed over it. The seed protects edited nodes, but re-seeding production is still not recommended.

## Production checklist

### Security

- [ ] `$settings['trusted_host_patterns']` set to the production domains
- [ ] `$settings['hash_salt']` from the environment, not committed
- [ ] Database credentials from the environment
- [ ] HTTPS enforced, HSTS enabled at the edge
- [ ] `settings.php` and `sites/default` read-only for the web server
- [ ] Private files path outside the web root if private files are added
- [ ] Admin accounts use strong unique passwords and MFA (e.g. the `tfa` module); the default `admin` username renamed
- [ ] Error display off: `$config['system.logging']['error_level'] = 'hide'`
- [ ] Development modules (`views_ui`, `field_ui`, `webform_ui`) uninstalled or restricted
- [ ] Security update notifications enabled and someone assigned to act on them

### Email

- [ ] SMTP configured (e.g. `symfony_mailer` or the host's mail service) **only after approval**. DDEV captures all mail in Mailpit.
- [ ] Replace `website@hrflow.example` (site email and the Webform handler) with a monitored address
- [ ] SPF, DKIM and DMARC records for the sending domain

### Performance

- [ ] Page cache and dynamic page cache on; CSS/JS aggregation on (`system.performance`)
- [ ] CDN or reverse proxy in front (cache HTML for anonymous users; purge on content change)
- [ ] Image styles generate correctly on the production file system
- [ ] Hero video served with long cache lifetimes; consider a CDN for `videos/`

### Operations

- [ ] Cron every 15 minutes or more often (search index, Webform purge, sitemap)
- [ ] Automated daily database and files backups, with a tested restore
- [ ] Uptime and error monitoring
- [ ] Log retention per policy
- [ ] Webform submission retention (currently 365 days) confirmed against the privacy policy

### Content and legal

- [ ] Privacy Policy, Terms of Use and Accessibility Statement reviewed by counsel or the business, and draft notices removed
- [ ] Hero placeholder footage replaced with licensed footage, or approved as is
- [ ] Manual accessibility testing completed (ACCESSIBILITY.md)
- [ ] Search engine indexing allowed (no `X-Robots-Tag: noindex` from the host)
- [ ] Sitemap submitted to search consoles

## Example: Pantheon

```sh
terminus site:create hrflow-technologies "HRFlow Technologies" "Drupal 11"
git remote add pantheon <pantheon-git-url>
git push pantheon main               # only with approval
terminus drush hrflow-technologies.dev -- deploy
```

Use Pantheon's Integrated Composer (`build_step: true` in `pantheon.yml`) and build the theme in CI before pushing, or commit `dist/` to a release branch.

## Example: containers on AWS (EKS or ECS)

Build an image that contains `vendor/`, `web/` and the built `dist/`. Mount `sites/default/files` on EFS or use S3 through `s3fs`. Supply settings through environment variables. Run `drush deploy` as a one-off job before shifting traffic, and run cron as a scheduled job. The portfolio entry "Acquia BLT Multisite to AWS EKS" documents a tested pattern.

## GitHub

The suggested repository name is `hrflow-drupal11-uswds`.

```sh
gh repo create anisur-rahman/hrflow-drupal11-uswds --private --source . --remote origin   # only with approval
git push -u origin main
```

The GitHub Actions workflow (`.github/workflows/site.yml`) does the following:
- lints PHP;
- installs a new site in DDEV;
- re-runs provisioning to check idempotency;
- checks configuration status;
- runs the Playwright and axe suite;
- uploads the report when a test fails.
