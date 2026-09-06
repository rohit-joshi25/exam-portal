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

mkdir -p storage/framework/{cache,sessions,views} storage/logs bootstrap/cache
for dir in storage/framework storage/logs bootstrap/cache; do
    chown -R www-data:www-data "$dir"
    chmod -R ug+rwx "$dir"
done

# JWT keys are often mounted read-only; only fix perms when writable.
if [ -d storage/keys ] && [ -w storage/keys ]; then
    chown -R www-data:www-data storage/keys 2>/dev/null || true
    if [ -f storage/keys/jwt-private.pem ] && [ -w storage/keys/jwt-private.pem ]; then
        chmod 640 storage/keys/jwt-private.pem 2>/dev/null || true
    fi
    if [ -f storage/keys/jwt-public.pem ] && [ -w storage/keys/jwt-public.pem ]; then
        chmod 644 storage/keys/jwt-public.pem 2>/dev/null || true
    fi
elif [ -f storage/keys/jwt-private.pem ]; then
    echo "JWT keys are read-only; skipping key permission changes."
fi

if [ "$RUN_MIGRATIONS" = "true" ]; then
    php artisan migrate --force --no-interaction
fi

if [ "$APP_ENV" = "production" ]; then
    php artisan config:cache
    php artisan route:cache
    # API-only service: skip view:cache (compiled path is unused).
else
    php artisan optimize:clear --no-interaction 2>/dev/null || true
fi

exec "$@"
