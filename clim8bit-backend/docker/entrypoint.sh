#!/bin/sh
# Prepares the application, then starts the web server given as CMD.
set -e

# Without an APP_KEY in .env, create one once and keep it in the storage volume.
if [ -z "$APP_KEY" ]; then
    key_file=storage/app/app.key
    if [ ! -s "$key_file" ]; then
        (umask 077 && php artisan key:generate --show --no-ansi > "$key_file")
    fi
    APP_KEY=$(cat "$key_file")
    export APP_KEY
fi

php artisan migrate --force

exec "$@"
