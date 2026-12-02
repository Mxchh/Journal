FROM php:8.3-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev unzip \
    && docker-php-ext-install pdo_pgsql \
    && a2enmod rewrite headers \
    && sed -ri 's/Listen 80/Listen 10000/' /etc/apache2/ports.conf \
    && printf '<VirtualHost *:10000>\n    DocumentRoot /var/www/html/public\n    <Directory /var/www/html/public>\n        Options FollowSymLinks\n        AllowOverride All\n        Require all granted\n        RewriteEngine On\n        RewriteCond %%{REQUEST_FILENAME} !-f\n        RewriteCond %%{REQUEST_FILENAME} !-d\n        RewriteRule ^ index.php [QSA,L]\n    </Directory>\n    ErrorLog ${APACHE_LOG_DIR}/error.log\n    CustomLog ${APACHE_LOG_DIR}/access.log combined\n</VirtualHost>\n' > /etc/apache2/sites-available/000-default.conf \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY . .

RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader \
    && php artisan storage:link \
    && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 10000

CMD ["sh", "-c", "php artisan route:clear && php artisan route:list --path=register && php artisan migrate --force && apache2-foreground"]
