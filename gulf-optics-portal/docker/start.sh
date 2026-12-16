#!/bin/sh
set -e

PORT="${PORT:-8080}"

# Frame photos live on the mounted volume; restore protection files.
mkdir -p /var/www/html/uploads/frames
cp -n /opt/frames-protect/.htaccess /opt/frames-protect/index.php /var/www/html/uploads/frames/ 2>/dev/null || true
chown -R www-data:www-data /var/www/html/uploads

# Create / upgrade database tables safely on each start.
php /var/www/html/docker/init_db.php

# Serve PHP directly; no Apache MPM configuration required.
exec php -S 0.0.0.0:"$PORT" -t /var/www/html
