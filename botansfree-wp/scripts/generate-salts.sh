#!/usr/bin/env bash
# Writes config/salts.php with fresh random keys (never commit it).
set -euo pipefail
cd "$(dirname "$0")/.."
[ -f config/salts.php ] && { echo "config/salts.php already exists"; exit 0; }
{
  echo "<?php"
  for k in AUTH_KEY SECURE_AUTH_KEY LOGGED_IN_KEY NONCE_KEY AUTH_SALT SECURE_AUTH_SALT LOGGED_IN_SALT NONCE_SALT; do
    printf "define( '%s', '%s' );\n" "$k" "$(openssl rand -base64 48 | tr -d '\n')"
  done
} > config/salts.php
chmod 640 config/salts.php
echo "config/salts.php created"
