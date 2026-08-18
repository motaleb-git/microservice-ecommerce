FROM php:8.3-cli-alpine

RUN apk add --no-cache \
    git \
    unzip \
    libzip-dev \
    icu-dev \
    oniguruma-dev \
    linux-headers \
    $PHPIZE_DEPS \
    && docker-php-ext-install pdo pdo_mysql mbstring zip intl pcntl sockets \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del $PHPIZE_DEPS linux-headers

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Build context will be monorepo root
WORKDIR /var/www/services/notification-service
COPY shared/php/messaging /var/www/shared/php/messaging
COPY services/notification-service/composer.json services/notification-service/composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist
COPY services/notification-service/ .
RUN composer dump-autoload --optimize
RUN chmod +x docker/entrypoint.sh
EXPOSE 8000
ENTRYPOINT ["docker/entrypoint.sh"]