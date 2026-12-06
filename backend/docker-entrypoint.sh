#!/bin/sh
set -e

# Render inyecta el puerto público en la variable PORT (10000 por defecto).
PORT="${PORT:-10000}"

sed -ri "s/^Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Evita advertencias de Apache si no puede resolver el hostname del contenedor.
echo "ServerName localhost" >> /etc/apache2/apache2.conf

exec apache2-foreground
