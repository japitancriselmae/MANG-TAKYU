#!/bin/sh
set -eu

port="${PORT:-10000}"

if [ "${VERCEL:-}" = "1" ]; then
    if [ -z "${APP_KEY:-}" ]; then
        echo "APP_KEY must be configured in Vercel Environment Variables." >&2
        exit 1
    fi

    if [ -z "${DB_CONNECTION:-}" ] || [ "$DB_CONNECTION" = "sqlite" ]; then
        echo "Configure an external database for Vercel; local SQLite will not persist." >&2
        exit 1
    fi
fi

if [ -z "${APP_KEY:-}" ] && ! { [ -f .env ] && grep -q '^APP_KEY=.' .env; }; then
    app_key_file="storage/app/docker-app.key"

    if [ -s "$app_key_file" ]; then
        APP_KEY="$(cat "$app_key_file")"
    else
        APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
        printf '%s\n' "$APP_KEY" > "$app_key_file"
        chmod 600 "$app_key_file"
        echo "APP_KEY was not set; generated one for this container. Set APP_KEY explicitly when it must remain stable between container replacements." >&2
    fi

    export APP_KEY
fi

case "$port" in
    ''|*[!0-9]*)
        echo "PORT must be a number between 1 and 65535." >&2
        exit 1
        ;;
esac

if [ "$port" -lt 1 ] || [ "$port" -gt 65535 ]; then
    echo "PORT must be a number between 1 and 65535." >&2
    exit 1
fi

sed -i "s/Listen 80/Listen ${port}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${port}>/" /etc/apache2/sites-available/000-default.conf

mkdir -p storage/app
chown -R www-data:www-data storage/app
if [ "${VERCEL:-}" = "1" ]; then
    php artisan mang-takyu:prepare-deployment
else
    php artisan migrate --force
    php artisan mang-takyu:bootstrap-manager
fi

if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    chown -R www-data:www-data database storage/app
fi

exec apache2-foreground
