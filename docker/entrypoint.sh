#!/bin/sh
set -e
cd /app
mkdir -p /data/storage/app/public /data/storage/app/private /data/storage/framework/cache/data /data/storage/framework/sessions /data/storage/framework/views /data/storage/logs
[ -L storage ] || { mv storage storage.image; ln -s /data/storage storage; }
[ -f /data/database.sqlite ] || touch /data/database.sqlite
chown -R www-data:www-data /data bootstrap/cache
run() { su -s /bin/sh www-data -c "$1"; }
run "php artisan migrate --force" && run "php artisan db:seed --force" && run "php artisan module:update"
ln -sfn /data/storage/app/public public/storage
run "php artisan config:cache -q && php artisan route:cache -q && php artisan view:cache -q && php artisan cache:clear -q"
exec supervisord -c /etc/supervisord.conf
