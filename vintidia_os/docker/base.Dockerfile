# PHP + nginx base used for development commands and for the final image.
FROM php:8.4-fpm-alpine
RUN apk add --no-cache nginx supervisor icu-libs icu-data-full libzip libpng libjpeg-turbo libwebp freetype \
 && apk add --no-cache --virtual .b $PHPIZE_DEPS icu-dev libzip-dev libpng-dev libjpeg-turbo-dev libwebp-dev freetype-dev \
 && docker-php-ext-configure gd --with-jpeg --with-webp --with-freetype \
 && docker-php-ext-install -j$(nproc) intl zip gd opcache pcntl exif bcmath \
 && apk del .b
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1
WORKDIR /app
