#!/bin/sh
set -eu

# Ensure Laravel writable paths are always writable by PHP-FPM worker.
mkdir -p /var/www/html/storage/framework/cache/data
mkdir -p /var/www/html/storage/framework/sessions
mkdir -p /var/www/html/storage/framework/views
mkdir -p /var/www/html/storage/logs
mkdir -p /var/www/html/bootstrap/cache

chmod -R 0777 /var/www/html/storage /var/www/html/bootstrap/cache

exec php-fpm
