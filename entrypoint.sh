#!/bin/bash
set -e
cd /var/www/html

# Keep .env in a persistent named volume and symlink it into the app root.
# Without this, every container recreation regenerates APP_KEY, which
# invalidates all sessions and permanently breaks encrypted settings
# (e.g. the SMTP password stored by the installer).
ENV_DIR=/var/www/html/.env-data
ENV_FILE="$ENV_DIR/.env"
mkdir -p "$ENV_DIR"
if [ ! -f "$ENV_FILE" ]; then
    cp .env.example "$ENV_FILE"
fi
ln -sfn "$ENV_FILE" .env

# Generate a key only when one is missing — the file itself now survives.
if ! grep -q '^APP_KEY=base64:' "$ENV_FILE"; then
    php artisan key:generate --force
fi

# Only cache config if already installed (install wizard writes .env and needs
# fresh config). Clear any stale cache while the wizard is still running.
if [ -f storage/app/installed ]; then
    php artisan config:cache
else
    php artisan config:clear >/dev/null 2>&1 || true
fi

exec apache2-foreground
