#!/bin/sh
set -e

cd /var/www/html

if [ -n "$DB_HOST" ] && [ "$DB_CONNECTION" = "mysql" ]; then
    echo "Waiting for MySQL at ${DB_HOST}:${DB_PORT:-3306}..."
    until php -r "
        try {
            new PDO(
                'mysql:host=' . getenv('DB_HOST') . ';port=' . (getenv('DB_PORT') ?: '3306'),
                getenv('DB_USERNAME'),
                getenv('DB_PASSWORD')
            );
            exit(0);
        } catch (Throwable \$e) {
            exit(1);
        }
    " 2>/dev/null; do
        sleep 2
    done
    echo "MySQL is ready."
fi

if [ -n "$REDIS_HOST" ]; then
    echo "Waiting for Redis at ${REDIS_HOST}:${REDIS_PORT:-6379}..."
    until php -r "
        try {
            \$s = @fsockopen(getenv('REDIS_HOST'), (int) (getenv('REDIS_PORT') ?: 6379), \$errno, \$errstr, 2);
            if (\$s) { fclose(\$s); exit(0); }
            exit(1);
        } catch (Throwable \$e) {
            exit(1);
        }
    " 2>/dev/null; do
        sleep 1
    done
    echo "Redis is ready."
fi

mkdir -p storage/framework/{cache,sessions,views} storage/logs bootstrap/cache public/storage
for dir in storage/framework storage/logs bootstrap/cache public/storage; do
    chown -R www-data:www-data "$dir" 2>/dev/null || true
    chmod -R ug+rwx "$dir" 2>/dev/null || true
done

if [ -d storage/keys ] && [ -w storage/keys ]; then
    chown -R www-data:www-data storage/keys 2>/dev/null || true
fi

if [ "$RUN_MIGRATIONS" = "true" ]; then
    php artisan migrate --force --no-interaction
fi

# Prod / K8s / Docker Compose: cache config for real DB+Redis (never sqlite dev path).
use_prod_boot="${APP_ENV:-}"
if [ "$use_prod_boot" != "production" ] && [ -n "${KUBERNETES_SERVICE_HOST:-}" ]; then
    use_prod_boot="production"
fi
if [ "$use_prod_boot" != "production" ] && [ "${DB_CONNECTION:-}" = "mysql" ] && [ -n "${DB_HOST:-}" ]; then
    use_prod_boot="production"
fi
if [ "$use_prod_boot" != "production" ] && [ "${CACHE_STORE:-}" = "redis" ] && [ -n "${REDIS_HOST:-}" ]; then
    use_prod_boot="production"
fi

if [ "$use_prod_boot" = "production" ]; then
    php artisan config:cache --no-interaction
    php artisan route:cache --no-interaction
    php artisan view:cache --no-interaction
else
    php artisan optimize:clear --no-interaction 2>/dev/null || true
fi

exec "$@"
