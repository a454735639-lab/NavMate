#!/bin/bash
set -e
if [ ! -f .env ]; then
    cp .env.example .env
    php artisan key:generate --force
fi
# Only cache config if already installed (install wizard writes .env and needs fresh config)
if [ -f storage/app/installed ]; then
    php artisan config:cache
fi
apache2-foreground
