FROM php:8.3-cli

ENV DB_HOST=127.0.0.1 \
    DB_PORT=3306 \
    DB_NAME=burmalab \
    DB_USER=burmalab_user \
    DB_PASS=burmalab_secret

# Install MariaDB server and PHP PDO MySQL extension
RUN apt-get update && apt-get install -y --no-install-recommends mariadb-server \
    && docker-php-ext-install -j$(nproc) pdo pdo_mysql \
    && rm -rf /var/lib/apt/lists/*

# Use production php.ini defaults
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

EXPOSE 10000

# Start MariaDB (64MB RAM cap for Render Free tier) and serve app via router.php
CMD ["sh", "-c", "mkdir -p /run/mysqld && chown -R mysql:mysql /run/mysqld /var/lib/mysql && mysqld --user=mysql --datadir=/var/lib/mysql --bind-address=127.0.0.1 --innodb-buffer-pool-size=64M & until mysqladmin ping -h 127.0.0.1 --silent; do sleep 1; done && php -S 0.0.0.0:${PORT:-80} router.php"]