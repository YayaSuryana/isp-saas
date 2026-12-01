# Image aplikasi: php-fpm untuk web, worker, dan scheduler.
FROM php:8.4-fpm-trixie

ARG APP_UID=1000
ARG APP_GID=1000

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        git \
        unzip \
        libfcgi-bin \
        libicu-dev \
        libpq-dev \
        libzip-dev \
    && docker-php-ext-install -j"$(nproc)" bcmath intl pcntl pdo_pgsql zip \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && rm -rf /var/lib/apt/lists/* /tmp/pear

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY php-fpm-pool.conf /usr/local/etc/php-fpm.d/zz-isp.conf
COPY php.ini /usr/local/etc/php/conf.d/zz-isp.ini

# Samakan UID/GID www-data dengan pemilik kode di host agar berkas di bind mount tidak berpindah pemilik (penting di VPS Linux).
RUN groupmod -o -g "${APP_GID}" www-data \
    && usermod -o -u "${APP_UID}" -g "${APP_GID}" www-data \
    && mkdir -p /var/www/.composer \
    && chown -R www-data:www-data /var/www \
    && git config --system --add safe.directory /var/www/html

ENV COMPOSER_HOME=/var/www/.composer

WORKDIR /var/www/html
USER www-data

EXPOSE 9000
CMD ["php-fpm"]
