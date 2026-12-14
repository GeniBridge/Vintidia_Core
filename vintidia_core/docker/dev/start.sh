#!/bin/sh
# Starts Vintidia Core in Developer mode on http://localhost:8080. Your plugins are in docker/dev/plugins.
set -e
cd "$(dirname "$0")"
PORT="${DEV_PORT:-8080}"
mkdir -p data plugins
[ -d plugins/Rates ] || cp -r ../../examples/Rates plugins/
if [ ! -f .env ]; then
  KEY="base64:$(head -c 32 /dev/urandom | base64)"
  cat > .env <<X
APP_NAME=Vintidia Core
BRAND_NAME=Vintidia
APP_ENV=local
APP_KEY=$KEY
APP_DEBUG=false
APP_URL=http://localhost:$PORT
APP_LOCALE=en
DB_CONNECTION=sqlite
DB_DATABASE=/data/database.sqlite
DB_JOURNAL_MODE=WAL
DB_BUSY_TIMEOUT=5000
SESSION_DRIVER=file
SESSION_SECURE_COOKIE=false
SESSION_COOKIE=vintidia_dev
CACHE_STORE=file
QUEUE_CONNECTION=sync
LOG_CHANNEL=single
CORE_DEV_MODE=true
CORE_DEV_PLUGINS_PATH=/plugins
X
  chmod 600 .env
fi
docker image inspect intellnix-php:8.4 >/dev/null 2>&1 || docker build -t intellnix-php:8.4 -f ../base.Dockerfile ..
docker compose up -d --build
echo "Waiting for the system…"
i=0; until docker compose exec -T core wget -qO- http://127.0.0.1/up >/dev/null 2>&1; do i=$((i+1)); [ $i -lt 60 ] || { echo "It did not start. See: docker compose logs"; exit 1; }; sleep 1; done
if [ ! -f data/.admin ]; then
  docker compose exec -T -u www-data core php artisan admin:create dev@example.com --file=/data/.admin
fi
echo "Open http://localhost:$PORT   e-mail: dev@example.com   password: in docker/dev/data/.admin"
echo "Plugins: docker/dev/plugins   Check one: docker compose exec -u www-data core php artisan module:check rates"
