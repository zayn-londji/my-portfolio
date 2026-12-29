#!/bin/sh
set -e

cd /var/www/html

# Ensure writable Laravel directories exist (especially when a volume is mounted on storage)
mkdir -p \
    storage/app/public \
    storage/app/private \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/testing \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache

# Remove stray dev/static files that conflict with Laravel dynamic routes
rm -f public/hot public/robots.txt

# Recreate public/storage symlink if missing or broken
su -s /bin/sh www-data -c "php artisan storage:link --force || true"

# Clear stale caches before migrations/re-caching
su -s /bin/sh www-data -c "php artisan optimize:clear"

# Run pending migrations by default (disable with RUN_MIGRATIONS=false if needed)
if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    echo "[entrypoint] Running database migrations..."
    su -s /bin/sh www-data -c "php artisan migrate --force"
    echo "[entrypoint] Ensuring default admin Master CV is seeded..."
    su -s /bin/sh www-data -c "php artisan db:seed --class=ZaynMasterResumeSeeder --force"
fi

# Warm production caches
echo "[entrypoint] Caching config, routes, views, and events..."
su -s /bin/sh www-data -c "php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan event:cache"

exec "$@"
