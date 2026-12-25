#!/bin/sh
set -e

# Ключ приложения создаётся один раз и хранится в томе, общем для app и queue.
if [ ! -s /state/app.key ]; then
    echo "base64:$(head -c 32 /dev/urandom | base64)" > /state/app.key
fi

cp .env.example .env
sed -i "s|^APP_KEY=.*|APP_KEY=$(cat /state/app.key)|" .env

if [ "$1" = "frankenphp" ]; then
    php artisan migrate --force
    php artisan db:seed --force
fi

exec "$@"
