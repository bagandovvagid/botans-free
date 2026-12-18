#!/usr/bin/env bash
# Restore the database (and optionally uploads) on the Docker server.
#   ./scripts/restore.sh                                   list backups
#   ./scripts/restore.sh db_2027-01-01_030000.sql.gz [uploads_2027-01-01_030000.tar.gz]
#
# This REPLACES the current database (and uploads, if given). Make a fresh
# backup first:  docker compose exec backup bash /backup.sh
set -euo pipefail
cd "$(dirname "$0")/.."

if [ $# -eq 0 ]; then
  echo "Server backups (/backups/server):"
  docker compose exec -T backup ls -lh /backups/server
  echo
  echo "WordPress-plugin backups (/backups):"
  docker compose exec -T backup sh -c 'ls -lh /backups | grep -E "db_|uploads_" || true'
  exit 0
fi

DB_FILE="$1"
UP_FILE="${2:-}"
case "$DB_FILE$UP_FILE" in *[!A-Za-z0-9._-]*) echo "Use a file name from the list"; exit 1 ;; esac

find_backup() {
  docker compose exec -T backup sh -c "for p in /backups/server/$1 /backups/$1; do [ -f \"\$p\" ] && echo \"\$p\" && break; done" < /dev/null
}
DB_PATH="$(find_backup "$DB_FILE")"
[ -n "$DB_PATH" ] || { echo "Backup $DB_FILE not found"; exit 1; }

read -r -p "Replace the current database with $DB_FILE? [y/N] " answer
[ "$answer" = "y" ] || { echo "Cancelled."; exit 1; }

docker compose exec -T backup sh -c "gunzip -c '$DB_PATH' | mariadb -h db -u \"\$DB_USER\" -p\"\$DB_PASSWORD\" \"\$DB_NAME\""
echo "Database restored."

if [ -n "$UP_FILE" ]; then
  UP_PATH="$(find_backup "$UP_FILE")"
  [ -n "$UP_PATH" ] || { echo "Backup $UP_FILE not found"; exit 1; }
  # Uploads are mounted read-only in `backup`; unpack through the wordpress container.
  docker compose cp "backup:$UP_PATH" ./uploads-restore.tar.gz
  docker compose cp ./uploads-restore.tar.gz wordpress:/tmp/uploads-restore.tar.gz
  docker compose exec -T wordpress sh -c 'cd /var/www/html/wp-content && find uploads -mindepth 1 -delete && tar -xzf /tmp/uploads-restore.tar.gz && chown -R www-data:www-data uploads && rm /tmp/uploads-restore.tar.gz'
  rm ./uploads-restore.tar.gz
  echo "Uploads restored."
fi

# Clear the page cache so visitors see the restored content.
docker compose exec -T wordpress sh -c 'find /var/cache/nginx/wp -mindepth 1 -delete' || true
echo "Done."
