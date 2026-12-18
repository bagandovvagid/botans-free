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
# php-fpm in Docker reads it as www-data (gid 33). Without rights to set that
# group the file has to be readable by everyone on this machine.
if chgrp 33 config/salts.php 2>/dev/null && [ "$(uname)" = Linux ]; then
  chmod 640 config/salts.php
else
  chmod 644 config/salts.php
fi
echo "config/salts.php created"
