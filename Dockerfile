FROM php:8.4-cli
RUN apt-get update && apt-get install -y git unzip libpng-dev libonig-dev libxml2-dev libzip-dev libexif-dev && docker-php-ext-install pdo_mysql mbstring xml gd zip exif && apt-get clean
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer
WORKDIR /app
COPY . .
RUN composer install --no-dev --optimize-autoloader --no-interaction
CMD bash -c 'unset PORT && php -S 0.0.0.0:8080 -t public'
