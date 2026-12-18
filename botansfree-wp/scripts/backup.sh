#!/usr/bin/env bash
# Server-level backup (runs inside the `backup` container).
#   bash /backup.sh          one backup now
#   bash /backup.sh --loop   every day at $BACKUP_HOUR:00 (container mode)
# Manual run on the server:  docker compose exec backup bash /backup.sh
set -euo pipefail

backup_once() {
  local stamp dir
  stamp="$(date -u +%Y-%m-%d_%H%M%S)"
  dir="/backups/server"
  mkdir -p "$dir"
  mariadb-dump -h "${DB_HOST:-db}" -u "$DB_USER" -p"$DB_PASSWORD" \
    --single-transaction --quick --routines --default-character-set=utf8mb4 "$DB_NAME" \
    | gzip -6 > "$dir/db_${stamp}.sql.gz.part"
  mv "$dir/db_${stamp}.sql.gz.part" "$dir/db_${stamp}.sql.gz"
  tar -czf "$dir/uploads_${stamp}.tar.gz.part" -C /data uploads
  mv "$dir/uploads_${stamp}.tar.gz.part" "$dir/uploads_${stamp}.tar.gz"
  # Keep only the last BACKUP_KEEP_DAYS days.
  find "$dir" -type f -name '*_20*' -mtime +"${BACKUP_KEEP_DAYS:-14}" -delete
  echo "[backup] $(date -u +%FT%TZ) done: db_${stamp}.sql.gz, uploads_${stamp}.tar.gz"
}

if [ "${1:-}" = "--loop" ]; then
  while :; do
    now=$(date +%s)
    next=$(date -d "today ${BACKUP_HOUR:-03}:00" +%s)
    [ "$next" -le "$now" ] && next=$(date -d "tomorrow ${BACKUP_HOUR:-03}:00" +%s)
    sleep $(( next - now ))
    backup_once || echo "[backup] FAILED at $(date -u +%FT%TZ)" >&2
  done
else
  backup_once
fi
