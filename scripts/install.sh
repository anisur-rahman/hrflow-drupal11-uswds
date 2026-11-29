#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
mode="${1:---refresh}"
case "$mode" in
  --new|--refresh) ;;
  *) echo "Usage: bash scripts/install.sh [--new|--refresh]" >&2; exit 2 ;;
esac

ddev start
ddev composer install
ddev exec --dir /var/www/html/web/themes/custom/hrflow_uswds bash -c '
  if [[ -f package-lock.json ]]; then npm ci; else npm install; fi
  npm run build
'
if [[ "$mode" == --new ]]; then
  tables="$(ddev mysql --skip-column-names --execute='SHOW TABLES')"
  if [[ -n "$tables" ]]; then
    echo 'The DDEV database is not empty. Use --refresh for an existing Drupal site.' >&2
    exit 1
  fi
  ddev drush site:install standard --site-name='HRFlow Technologies' --account-name=admin -y
fi
ddev drush en paragraphs media media_library layout_builder views_ui path search link webform_ui -y
ddev drush theme:enable hrflow_uswds -y
ddev drush config:set system.theme default hrflow_uswds -y
ddev drush php:script /var/www/html/scripts/seed.php
ddev drush cr
ddev drush core:cron
