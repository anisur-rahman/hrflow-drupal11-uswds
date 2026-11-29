#!/usr/bin/env bash
# Installs or refreshes the HRFlow Drupal site in DDEV.
#
#   bash scripts/install.sh --new       Install Drupal into an EMPTY database, then provision.
#   bash scripts/install.sh --refresh   Provision an existing HRFlow site (idempotent).
#
# --new refuses to run if the database already has tables. Neither mode drops
# or resets a database. Take a snapshot first: ddev snapshot --name before-refresh
set -euo pipefail
cd "$(dirname "$0")/.."

mode="${1:-}"
case "$mode" in
  --new|--refresh) ;;
  *) echo "Usage: bash scripts/install.sh --new|--refresh" >&2; exit 2 ;;
esac

step() { printf '\n\033[1m==> %s\033[0m\n' "$*"; }

step "Starting DDEV"
ddev start

step "Installing PHP dependencies"
ddev composer install --no-interaction

step "Building the theme (USWDS + Sass)"
ddev exec --dir /var/www/html/web/themes/custom/hrflow_uswds bash -c '
  if [[ -f package-lock.json ]]; then npm ci --no-audit --no-fund; else npm install --no-audit --no-fund; fi
  npm run build
'

if [[ "$mode" == --new ]]; then
  tables="$(ddev mysql --skip-column-names --execute='SHOW TABLES' | wc -l | tr -d ' ')"
  if [[ "$tables" != 0 ]]; then
    echo "The DDEV database already has $tables tables. Use --refresh for an existing site." >&2
    exit 1
  fi
  step "Installing Drupal (Standard profile)"
  ddev drush site:install standard --site-name='HRFlow Technologies' --account-name=admin --site-mail=website@hrflow.example -y
fi

step "Pointing configuration sync at config/sync"
settings=web/sites/default/settings.php
chmod u+w "$settings" web/sites/default
grep -q "config/sync" "$settings" || printf "\n\$settings['config_sync_directory'] = '../config/sync';\n" >> "$settings"
ddev mutagen sync >/dev/null 2>&1 || true

step "Enabling modules"
ddev drush pm:install -y \
  field_ui options link image media media_library taxonomy menu_ui path contextual \
  paragraphs entity_reference_revisions layout_builder layout_discovery views_ui \
  search search_node inline_form_errors webform webform_ui \
  token pathauto redirect simple_sitemap honeypot \
  metatag metatag_open_graph metatag_twitter_cards \
  schema_metatag schema_organization schema_article schema_web_page

step "Activating the theme"
ddev drush theme:install hrflow_uswds -y
ddev drush config:set system.theme default hrflow_uswds -y

step "Provisioning content model, content and configuration"
ddev drush php:script scripts/seed.php

step "Rebuilding caches, search index and sitemap"
ddev drush cache:rebuild
ddev drush core:cron
ddev drush simple-sitemap:generate

step "Done"
echo "Site:  https://hrflow-drupal11.ddev.site"
echo "Login: ddev drush user:login"
echo "Mail:  ddev launch -m   (Mailpit captures all outgoing email)"
