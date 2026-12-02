FROM php:8.3-apache

ARG DB_NAME=burmalab
ARG DB_USER=burmalab_user
ARG DB_PASS=burmalab_secret
ARG DB_ROOT_PASS=root_secret

RUN apt-get update && apt-get install -y --no-install-recommends \
        mariadb-server \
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

WORKDIR /var/www/html
COPY . /var/www/html
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh

# Initialize MariaDB and preinstall burmalab.sql into the image layer
RUN mkdir -p /run/mysqld /var/lib/mysql \
    && chown -R mysql:mysql /run/mysqld /var/lib/mysql \
    && mariadb-install-db --user=mysql --datadir=/var/lib/mysql > /dev/null \
    && mysqld --user=mysql --datadir=/var/lib/mysql --bind-address=127.0.0.1 & \
    for i in $(seq 1 30); do mysqladmin ping -h 127.0.0.1 --silent && break; sleep 1; done \
    && mysql -u root -e "CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; \
        CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}'; \
        CREATE USER IF NOT EXISTS '${DB_USER}'@'127.0.0.1' IDENTIFIED BY '${DB_PASS}'; \
        GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'localhost'; \
        GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'127.0.0.1'; \
        ALTER USER 'root'@'localhost' IDENTIFIED BY '${DB_ROOT_PASS}'; \
        FLUSH PRIVILEGES;" \
    && sed 's/utf8mb4_0900_ai_ci/utf8mb4_unicode_ci/g' /var/www/html/burmalab.sql | mysql -u root -p"${DB_ROOT_PASS}" "${DB_NAME}" \
    && mysqladmin -u root -p"${DB_ROOT_PASS}" shutdown \
    && rm -f /var/www/html/burmalab.sql \
    && chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html \
    && sed -i 's/\r$//' /usr/local/bin/docker-entrypoint.sh \
    && chmod +x /usr/local/bin/docker-entrypoint.sh

EXPOSE 10000

ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]