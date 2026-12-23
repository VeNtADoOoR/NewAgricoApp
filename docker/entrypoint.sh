#!/bin/sh
set -e

php artisan migrate --force
php artisan storage:link --force
chown -R www-data:www-data storage bootstrap/cache

exec "$@"
