FROM php:8.4-cli

RUN apt-get update && apt-get install -y \
    libpq-dev \
    libpng-dev \
    libjpeg-dev \
    libwebp-dev \
    libzip-dev \
    unzip \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install pdo_pgsql gd pcntl sockets zip \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY composer.json composer.lock* ./
RUN composer install --optimize-autoloader --no-scripts --no-dev

COPY . .
RUN composer dump-autoload --optimize

# Copiar config de RoadRunner y descargar binario
RUN cp vendor/laravel/octane/src/Commands/stubs/rr.yaml .rr.yaml \
    && ./vendor/bin/rr get-binary -f

RUN php artisan config:clear

EXPOSE 3001

CMD ["php", "artisan", "octane:start", "--server=roadrunner", "--host=0.0.0.0", "--port=3001"]
