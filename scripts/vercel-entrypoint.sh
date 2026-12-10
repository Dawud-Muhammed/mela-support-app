#!/bin/sh
set -eu

if [ "${SKIP_BOOT_MIGRATIONS:-0}" != "1" ]; then
    php artisan app:prepare-deployment --no-interaction
fi

exec frankenphp run --config /etc/frankenphp/Caddyfile
