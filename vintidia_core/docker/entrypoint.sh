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
if [ "$CORE_DEV_MODE" = "true" ] && [ -n "$CORE_DEV_PLUGINS_PATH" ]; then
  # plugins are being written: nothing is cached, so every saved file is used at once
  echo "opcache.validate_timestamps=1
opcache.revalidate_freq=0" > /usr/local/etc/php/conf.d/zzz-dev.ini
  run "php artisan optimize:clear -q"
  exec supervisord -c /etc/supervisord.conf
fi
run "php artisan config:cache -q && php artisan route:cache -q && php artisan view:cache -q && php artisan cache:clear -q"
exec supervisord -c /etc/supervisord.conf
