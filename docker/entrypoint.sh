#!/bin/sh
# Arranque del contenedor de la app: migra, arma las cachés con las variables
# reales del entorno (no las del build) y levanta web + scheduler.
set -e
cd /app

# Caddy escucha solo HTTP en el puerto que da Railway, en IPv4 e IPv6
# (la red privada de Railway usa IPv6).
export SERVER_NAME=":${PORT:-8080}"

php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache

chown -R www-data:www-data storage bootstrap/cache

exec supervisord -c /etc/supervisor/supervisord.conf
