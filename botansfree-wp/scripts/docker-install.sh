#!/usr/bin/env bash
# First-time WordPress install inside the Docker stack: creates the admin,
# switches the site to Russian, activates the theme and plugin and loads
# the starter content. Safe to re-run (skips what already exists).
set -euo pipefail
cd "$(dirname "$0")/.."
set -a; . ./.env; set +a

wp() { docker compose exec -T cron wp --path=/var/www/html "$@"; }

# Wait until the wordpress container has unpacked all files: only then does its
# main process become php-fpm. Checking for one file is not enough, the rest may
# still be on the way.
tries=0
until docker compose exec -T wordpress grep -q "php-fpm: master" /proc/1/cmdline < /dev/null; do
  tries=$((tries + 1))
  [ "$tries" -lt 90 ] || { echo "WordPress did not start in 3 minutes: docker compose logs wordpress"; exit 1; }
  sleep 2
done

if ! wp core is-installed 2>/dev/null; then
  ADMIN_PASS="$(openssl rand -base64 18 | tr -d '/+=')"
  wp core install --url="https://${DOMAIN}" --title="BotansFree" \
    --admin_user="${WP_ADMIN_USER:-admin}" --admin_password="$ADMIN_PASS" \
    --admin_email="${WP_ADMIN_EMAIL:?Set WP_ADMIN_EMAIL in .env}" --skip-email
  echo "Admin: ${WP_ADMIN_USER:-admin} / password: $ADMIN_PASS"
  echo "Save it in your password manager now — it is not stored anywhere else."
fi

wp language core install ru_RU --activate || true
wp theme activate botansfree
wp plugin activate botansfree-core
wp plugin delete hello akismet 2>/dev/null || true
wp eval-file /var/www/scripts/seed.php
wp rewrite flush
echo "✓ Done. Admin panel: https://${DOMAIN}/wp-admin/"
