#!/usr/bin/env bash
set -e

mkdir -p /run/mysqld
chown -R mysql:mysql /run/mysqld /var/lib/mysql

# Start preinstalled MariaDB tuned for Render's 512 MB RAM tier
mysqld --user=mysql --datadir=/var/lib/mysql \
    --bind-address=127.0.0.1 \
    --innodb-buffer-pool-size=64M \
    --max-connections=30 &

until mysqladmin ping -h 127.0.0.1 --silent; do
    sleep 1
done

# Bind Apache to Render's dynamic $PORT (defaults to 80 locally)
PORT_NUM="${PORT:-80}"
sed -i "s/Listen 80/Listen ${PORT_NUM}/g" /etc/apache2/ports.conf
sed -i "s/:80/:${PORT_NUM}/g" /etc/apache2/sites-available/000-default.conf

exec apache2-foreground