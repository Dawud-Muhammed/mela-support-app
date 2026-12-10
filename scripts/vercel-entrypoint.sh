#!/bin/sh
set -eu

if [ "${SKIP_BOOT_MIGRATIONS:-0}" != "1" ]; then
    php artisan migrate --force
    php artisan db:seed --force
    php artisan union:bootstrap-env
fi

exec frankenphp run --config /etc/frankenphp/Caddyfile
