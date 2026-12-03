FROM php:8.3-cli

RUN docker-php-ext-install -j$(nproc) pdo pdo_mysql
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

WORKDIR /var/www/html
COPY . /var/www/html

EXPOSE 80

CMD ["sh", "-c", "php -S 0.0.0.0:${PORT:-80} router.php"]