#!/usr/bin/env sh
set -eu

PORT="${PORT:-10000}"

# Configure Apache to listen on Render's $PORT
sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Ensure storage & cache directories exist and are writable
mkdir -p \
    /var/www/html/storage/app/public/site \
    /var/www/html/storage/app/private \
    /var/www/html/storage/framework/cache/data \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/logs \
    /var/www/html/bootstrap/cache

chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R ug+rwx /var/www/html/storage /var/www/html/bootstrap/cache

# Ensure public/storage symlink exists
php /var/www/html/artisan storage:link --force || true

# Run migrations and idempotent seeders
php /var/www/html/artisan migrate --force --no-interaction
php /var/www/html/artisan db:seed --force --no-interaction

# Cache config, routes, and views for production
php /var/www/html/artisan optimize

# Ensure www-data owns any files created by artisan commands above
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
