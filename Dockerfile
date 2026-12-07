FROM php:8.4-cli-bookworm

RUN apt-get update \
  && apt-get install -y --no-install-recommends \
    git unzip libpq-dev libzip-dev libcurl4-openssl-dev \
  && docker-php-ext-install pdo_pgsql pdo_mysql curl \
  && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/app

COPY app/composer.json app/composer.lock ./
RUN composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction

COPY app/ ./
COPY docker/entrypoint.sh /entrypoint.sh
RUN chmod +x /entrypoint.sh \
  && mkdir -p data \
  && chown -R www-data:www-data /var/www/app

ENV PORT=10000
EXPOSE 10000

USER www-data
ENTRYPOINT ["/entrypoint.sh"]
