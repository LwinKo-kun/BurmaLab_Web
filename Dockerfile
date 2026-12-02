FROM php:8.3-apache

ENV DB_HOST=127.0.0.1 \
    DB_PORT=3306 \
    DB_NAME=burmalab \
    DB_USER=burmalab_user \
    DB_PASS=burmalab_secret

RUN apt-get update && apt-get install -y --no-install-recommends mariadb-server \
    && docker-php-ext-install -j$(nproc) pdo pdo_mysql \
    && a2enmod rewrite deflate expires headers \
    && rm -rf /var/lib/apt/lists/*

RUN printf '<Directory /var/www/html>\n\
    Options -Indexes +FollowSymLinks\n\
    AllowOverride All\n\
    Require all granted\n\
</Directory>\n' > /etc/apache2/conf-available/burmalab.conf \
    && a2enconf burmalab

RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

# Pre-create MariaDB data directory, database, and user inside the image
RUN mkdir -p /run/mysqld /var/lib/mysql \
    && chown -R mysql:mysql /run/mysqld /var/lib/mysql \
    && mariadb-install-db --user=mysql --datadir=/var/lib/mysql > /dev/null \
    && mysqld --user=mysql --datadir=/var/lib/mysql --bind-address=127.0.0.1 & \
    for i in $(seq 1 30); do mysqladmin ping -h 127.0.0.1 --silent && break; sleep 1; done \
    && mysql -u root -e "CREATE DATABASE IF NOT EXISTS burmalab CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; \
        CREATE USER IF NOT EXISTS 'burmalab_user'@'127.0.0.1' IDENTIFIED BY 'burmalab_secret'; \
        CREATE USER IF NOT EXISTS 'burmalab_user'@'localhost' IDENTIFIED BY 'burmalab_secret'; \
        GRANT ALL PRIVILEGES ON burmalab.* TO 'burmalab_user'@'127.0.0.1'; \
        GRANT ALL PRIVILEGES ON burmalab.* TO 'burmalab_user'@'localhost'; \
        FLUSH PRIVILEGES;" \
    && mysqladmin -u root shutdown

WORKDIR /var/www/html
COPY . /var/www/html

RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html

EXPOSE 10000

CMD ["sh", "-c", "mkdir -p /run/mysqld && chown -R mysql:mysql /run/mysqld /var/lib/mysql && mysqld --user=mysql --datadir=/var/lib/mysql --bind-address=127.0.0.1 --innodb-buffer-pool-size=64M & until mysqladmin ping -h 127.0.0.1 --silent; do sleep 1; done && sed -i \"s/Listen 80/Listen ${PORT:-80}/g\" /etc/apache2/ports.conf && sed -i \"s/:80/:${PORT:-80}/g\" /etc/apache2/sites-available/000-default.conf && apache2-foreground"]