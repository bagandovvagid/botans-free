#!/usr/bin/env bash
# One-time local setup on macOS/Linux with PHP 8.1+ and MariaDB/MySQL.
#   1. Create the database and user (see README), fill .env (copy .env.example).
#   2. ./scripts/setup-local.sh
#   3. Start the dev server: php .local/wp-cli.phar server --path=.local/wordpress --port=8090
set -euo pipefail
cd "$(dirname "$0")/.."
ROOT="$(pwd)"
wp() { php "$ROOT/.local/wp-cli.phar" --path="$ROOT/.local/wordpress" "$@"; }

[ -f .env ] || { echo "Create .env first (cp .env.example .env)"; exit 1; }
set -a; . ./.env; set +a

mkdir -p .local
[ -f .local/wp-cli.phar ] || curl -sSL -o .local/wp-cli.phar https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar
[ -d .local/wordpress ] || wp core download --locale=ru_RU

./scripts/generate-salts.sh

# Thin wp-config that loads the shared config.
cat > .local/wordpress/wp-config.php <<PHP
<?php
if ( ! defined( 'ABSPATH' ) ) { define( 'ABSPATH', __DIR__ . '/' ); }
require '$ROOT/config/wp-config.php';
require_once ABSPATH . 'wp-settings.php';
PHP

# Our theme and plugin are linked, not copied — edit them in wp-content/.
ln -sfn "$ROOT/wp-content/themes/botansfree" .local/wordpress/wp-content/themes/botansfree
ln -sfn "$ROOT/wp-content/plugins/botansfree-core" .local/wordpress/wp-content/plugins/botansfree-core

if ! wp core is-installed 2>/dev/null; then
  ADMIN_PASS="$(openssl rand -base64 18 | tr -d '/+=')"
  wp core install --url="$WP_HOME" --title="BotansFree" --admin_user="${WP_ADMIN_USER:-admin}" \
    --admin_password="$ADMIN_PASS" --admin_email="${WP_ADMIN_EMAIL:-admin@example.com}" --skip-email
  printf 'WP_ADMIN_USER=%s\nWP_ADMIN_PASSWORD=%s\n' "${WP_ADMIN_USER:-admin}" "$ADMIN_PASS" > .local/admin-credentials.txt
  chmod 600 .local/admin-credentials.txt
  echo "Admin login saved to .local/admin-credentials.txt"
fi

wp language core install ru_RU --activate >/dev/null 2>&1 || true
wp theme activate botansfree
wp plugin activate botansfree-core
wp plugin delete hello akismet >/dev/null 2>&1 || true
wp eval-file scripts/seed.php
wp rewrite flush
echo "Done: $WP_HOME"
