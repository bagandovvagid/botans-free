#!/usr/bin/env bash
# First start on the server: gets a Let's Encrypt certificate and brings
# the whole stack up. Run once; afterwards `docker compose up -d` is enough.
# Needs: DNS A-record of DOMAIN (and www.DOMAIN) pointing at this server,
# ports 80 and 443 free, DOMAIN and LETSENCRYPT_EMAIL set in .env.
set -euo pipefail
cd "$(dirname "$0")/.."

[ -f .env ] || { echo "Create .env first: cp .env.example .env"; exit 1; }
set -a; . ./.env; set +a
: "${DOMAIN:?Set DOMAIN in .env}"
: "${LETSENCRYPT_EMAIL:?Set LETSENCRYPT_EMAIL in .env}"

LIVE="docker/certbot/conf/live/${DOMAIN}"
mkdir -p docker/certbot/www "$LIVE"

if [ ! -f "$LIVE/fullchain.pem" ]; then
  echo "→ Temporary self-signed certificate so nginx can start"
  docker compose run --rm --entrypoint sh certbot -c \
    "openssl req -x509 -nodes -newkey rsa:2048 -days 1 -subj '/CN=localhost' \
     -keyout '/etc/letsencrypt/live/${DOMAIN}/privkey.pem' -out '/etc/letsencrypt/live/${DOMAIN}/fullchain.pem'"
  DUMMY=1
fi

echo "→ Starting the stack"
docker compose up -d

if [ "${DUMMY:-0}" = "1" ]; then
  echo "→ Requesting the real certificate"
  docker compose run --rm --entrypoint sh certbot -c \
    "rm -f '/etc/letsencrypt/live/${DOMAIN}/privkey.pem' '/etc/letsencrypt/live/${DOMAIN}/fullchain.pem' && rmdir '/etc/letsencrypt/live/${DOMAIN}'"
  docker compose run --rm --entrypoint certbot certbot certonly --webroot -w /var/www/certbot \
    -d "$DOMAIN" -d "www.$DOMAIN" --email "$LETSENCRYPT_EMAIL" --agree-tos --no-eff-email --non-interactive
  docker compose exec nginx nginx -s reload
fi

echo "✓ https://${DOMAIN} is up. Next: ./scripts/docker-install.sh (first time only)"
