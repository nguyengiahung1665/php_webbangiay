FROM composer:2 AS composer_bin
FROM php:8.3-apache
RUN apt-get update && apt-get install -y --no-install-recommends libfreetype6-dev libjpeg62-turbo-dev libpng-dev libwebp-dev libzip-dev libonig-dev unzip && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp && docker-php-ext-install -j2 pdo_mysql gd zip mbstring bcmath opcache && a2enmod rewrite && sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf && printf '%s\n' '<Directory /var/www/html/public>' 'AllowOverride All' 'Options -Indexes +FollowSymLinks' 'Require all granted' '</Directory>' > /etc/apache2/conf-available/sneakershop.conf && a2enconf sneakershop && rm -rf /var/lib/apt/lists/*
COPY --from=composer_bin /usr/bin/composer /usr/local/bin/composer
WORKDIR /var/www/html
COPY . .
RUN mkdir -p storage/app/private storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache && COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --prefer-dist --no-interaction --no-progress --optimize-autoloader && chown -R www-data:www-data storage bootstrap/cache
RUN chmod +x deploy/start.sh
EXPOSE 80
CMD ["./deploy/start.sh"]
