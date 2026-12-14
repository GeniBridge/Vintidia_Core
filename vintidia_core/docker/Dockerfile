# Production image: built code inside, data (database, uploads, logs) in ./data.
FROM node:22-alpine AS assets
WORKDIR /app
COPY src/package.json src/package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY src/vite.config.js ./
COPY src/resources resources
COPY src/public public
RUN npm run build

FROM intellnix-php:8.4
# docker/dev builds with test tools so plugin tests can run; a normal image has none
ARG COMPOSER_DEV=--no-dev
COPY src/composer.json src/composer.lock ./
RUN composer install $COMPOSER_DEV --no-scripts --no-autoloader --prefer-dist --no-interaction -q
COPY src .
COPY --from=assets /app/public/build public/build
RUN composer dump-autoload --optimize $COMPOSER_DEV -q && rm -f .env database/*.sqlite && mkdir -p /data
COPY docker/nginx.conf /etc/nginx/nginx.conf
COPY docker/supervisord.conf /etc/supervisord.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-site.ini
COPY docker/entrypoint.sh /entrypoint.sh
RUN chmod +x /entrypoint.sh && printf '[www]\nuser=www-data\ngroup=www-data\nlisten=127.0.0.1:9000\npm=dynamic\npm.max_children=12\npm.start_servers=2\npm.min_spare_servers=2\npm.max_spare_servers=4\npm.max_requests=500\nclear_env=no\n' > /usr/local/etc/php-fpm.d/www.conf
EXPOSE 80
HEALTHCHECK --interval=30s --timeout=5s --start-period=30s CMD wget -qO- http://127.0.0.1/up >/dev/null || exit 1
ENTRYPOINT ["/entrypoint.sh"]
