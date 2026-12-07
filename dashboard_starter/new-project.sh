#!/bin/sh
# Create a new dashboard project from this starter.
#
#   ./new-project.sh <folder> <domain> "<Brand name>" ["<tagline>"]
#   ./new-project.sh /srv/acme_os os.acme.com "Acme" "Smart tools for growing teams"
#
# It copies the starter (no data, no secrets), writes a production .env with a new APP_KEY (mode 600),
# and the nginx proxy file. Then: point DNS, get the certificate, docker compose up -d --build, create the admin.
set -eu
[ $# -ge 3 ] || { sed -n '2,8p' "$0"; exit 1; }
DEST=$1; DOMAIN=$2; NAME=$3; TAGLINE=${4:-}
SRC=$(cd "$(dirname "$0")" && pwd)
[ ! -e "$DEST" ] || { echo "$DEST already exists"; exit 1; }
SLUG=$(basename "$DEST" | tr 'A-Z.-' 'a-z__' | tr -cd 'a-z0-9_')
COOKIE=$(echo "$SLUG" | tr -cd 'a-z0-9_')

mkdir -p "$DEST"
tar -C "$SRC" --exclude=./data --exclude=./.env --exclude=./.admin-pass --exclude=./new-project.sh --exclude=./docs \
    --exclude=./src/node_modules --exclude=./src/public/build --exclude=./src/.env \
    --exclude='./src/storage/framework/views/*.php' --exclude='./src/storage/framework/sessions/*' --exclude='./src/storage/logs/*' \
    --exclude='*.sqlite' --exclude='*.bak-*' -cf - . | tar -C "$DEST" -xf -
mkdir -p "$DEST/data"

umask 077
cat > "$DEST/.env" <<EOF
APP_SLUG=$SLUG
APP_NAME="$NAME"
BRAND_NAME="$NAME"
BRAND_TAGLINE="$TAGLINE"
APP_ENV=production
APP_KEY=base64:$(head -c 32 /dev/urandom | base64)
APP_DEBUG=false
APP_URL=https://$DOMAIN
APP_LOCALE=en
LOG_CHANNEL=single
LOG_LEVEL=warning
DB_CONNECTION=sqlite
DB_DATABASE=/data/database.sqlite
DB_JOURNAL_MODE=wal
DB_BUSY_TIMEOUT=5000
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
SESSION_PATH=/
SESSION_COOKIE=$COOKIE
SESSION_SAME_SITE=lax
CACHE_STORE=database
QUEUE_CONNECTION=database
EOF
umask 022

sed -e "s/__DOMAIN__/$DOMAIN/g" -e "s/__SLUG__/$SLUG/g" "$SRC/docker/proxy.conf.example" > "$DEST/docker/proxy.conf"

cat <<EOF
Created $DEST (container: $SLUG)
Next:
  1. DNS: point $DOMAIN to this server.
  2. Proxy: copy $DEST/docker/proxy.conf to /srv/docker/nginx/conf.d/$SLUG.conf, get the certificate
     (certbot webroot /srv/docker/nginx/certbot-webroot), reload nginx.
  3. Brand: colours in src/resources/css/theme.css, logo in src/resources/views/brand/, favicon in src/public/favicon.svg.
  4. Start: cd $DEST && docker compose up -d --build
  5. Admin: docker exec -u www-data $SLUG php artisan admin:create <email> --file=/data/pw
     then: mv data/pw .admin-pass && chmod 600 .admin-pass   (sign in and change the password)
EOF
