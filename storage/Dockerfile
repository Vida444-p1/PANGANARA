FROM php:8.2-apache

RUN a2enmod rewrite

RUN { \
    echo 'upload_max_filesize = 50M'; \
    echo 'post_max_size = 55M'; \
} > /usr/local/etc/php/conf.d/storage.ini

WORKDIR /var/www/html

COPY index.php .htaccess /var/www/html/

RUN mkdir -p /data && chown -R www-data:www-data /data /var/www/html

EXPOSE 9000

RUN sed -i 's/Listen 80/Listen 9000/' /etc/apache2/ports.conf \
    && sed -i 's/:80/:9000/' /etc/apache2/sites-available/000-default.conf \
    && sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf
