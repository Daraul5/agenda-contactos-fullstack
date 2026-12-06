FROM php:8.3-apache

# pdo_mysql para la base de datos y mod_rewrite para conservar el header
# Authorization cuando Apache lo recibe a través de un proxy.
RUN apt-get update \
    && apt-get install -y --no-install-recommends libonig-dev \
    && docker-php-ext-install pdo_mysql mbstring \
    && rm -rf /var/lib/apt/lists/* \
    && a2enmod headers rewrite setenvif

# El contrato permite fotos de hasta 5 MB. PHP trae 2 MB por defecto.
RUN printf '%s\n' \
    'upload_max_filesize = 5M' \
    'post_max_size = 8M' \
    'memory_limit = 128M' \
    > /usr/local/etc/php/conf.d/agenda-uploads.ini

RUN printf '%s\n' \
    '<Directory /var/www/html>' \
    '    AllowOverride All' \
    '    Require all granted' \
    '    Options -Indexes' \
    '    CGIPassAuth On' \
    '    RewriteEngine On' \
    '    RewriteCond %{HTTP:Authorization} .' \
    '    RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]' \
    '</Directory>' \
    '<FilesMatch "^(database|auth|cors)\.php$">' \
    '    Require all denied' \
    '</FilesMatch>' \
    '<FilesMatch "^(Dockerfile|docker-entrypoint\.sh|schema\.sql|\.dockerignore)$">' \
    '    Require all denied' \
    '</FilesMatch>' \
    > /etc/apache2/conf-available/agenda.conf \
    && a2enconf agenda

WORKDIR /var/www/html

COPY . /var/www/html/

RUN mkdir -p /var/www/html/api/uploads/usuarios /var/www/html/api/uploads/contactos \
    && chown -R www-data:www-data /var/www/html/api/uploads

COPY docker-entrypoint.sh /usr/local/bin/agenda-entrypoint
RUN chmod +x /usr/local/bin/agenda-entrypoint

EXPOSE 10000

CMD ["agenda-entrypoint"]
