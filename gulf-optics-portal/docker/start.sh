#!/bin/sh
set -e

# Railway tells the app which port to listen on via $PORT.
PORT="${PORT:-8080}"
sed -i "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Frame photos live on the mounted volume; make sure the folder and its
# "never execute scripts" guards exist there.
mkdir -p /var/www/html/uploads/frames
cp -n /opt/frames-protect/.htaccess /opt/frames-protect/index.php /var/www/html/uploads/frames/ 2>/dev/null || true
chown -R www-data:www-data /var/www/html/uploads

# Create / upgrade the database tables (safe to run on every start).
php /var/www/html/docker/init_db.php || echo "WARNING: database setup did not finish; check the MySQL variables."

exec apache2-foreground
