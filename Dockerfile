FROM php:8.2-apache

RUN docker-php-ext-install pdo_mysql

RUN a2enmod rewrite \
    && sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

RUN { \
        echo 'upload_max_filesize=6M'; \
        echo 'post_max_size=40M'; \
        echo 'max_file_uploads=10'; \
    } > /usr/local/etc/php/conf.d/icf-uploads.ini

WORKDIR /var/www/html

COPY icf-entry-portal/ /var/www/html/

RUN mkdir -p /var/www/html/storage/private_uploads \
    && chown -R www-data:www-data /var/www/html/storage \
    && chmod 700 /var/www/html/storage/private_uploads

CMD ["sh", "-c", "PORT=${PORT:-80}; sed -i -E \"s/Listen [0-9]+/Listen ${PORT}/\" /etc/apache2/ports.conf && sed -i -E \"s/<VirtualHost \\*:[0-9]+>/<VirtualHost *:${PORT}>/\" /etc/apache2/sites-available/000-default.conf && exec apache2-foreground"]
