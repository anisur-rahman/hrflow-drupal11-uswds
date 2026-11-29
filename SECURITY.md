# Security policy

## Reporting a vulnerability

Please **do not open a public issue** for security problems.

Report vulnerabilities privately through GitHub: open the repository's **Security** tab and choose **Report a vulnerability**, or go directly to https://github.com/anisur-rahman/hrflow-drupal11-uswds/security/advisories/new.

Include the affected page, command or file, steps to reproduce, and the impact you expect. We will acknowledge the report, investigate, and agree on a disclosure timeline with you.

## Scope

- Custom code in this repository: the `hrflow_uswds` theme, `scripts/`, the seed content and the configuration in `config/sync/`.
- Vulnerabilities in Drupal core or contributed modules should be reported to the [Drupal Security Team](https://www.drupal.org/drupal-security-team/security-team-procedures). This project picks up their releases through Composer and Dependabot.

## Supported versions

Only the latest commit on `main` is supported. This repository is a local development project; see [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) for the hardening checklist required before any production deployment.
