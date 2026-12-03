FROM php:8.3-apache

# Allow .htaccess overrides (custom 404, directory protection, upload blocking)
RUN printf '<Directory /var/www/html>\n    AllowOverride All\n</Directory>\n' \
    > /etc/apache2/conf-available/foundit.conf \
    && a2enconf foundit

# Match FoundIt's 3 MB photo upload limit (PHP default is 2M)
RUN printf 'upload_max_filesize = 5M\npost_max_size = 8M\n' \
    > /usr/local/etc/php/conf.d/foundit-uploads.ini

WORKDIR /var/www/html
COPY . /var/www/html/

RUN mkdir -p storage uploads/items \
    && chown -R www-data:www-data storage uploads \
    && chmod -R 755 storage uploads

EXPOSE 80

# Honor Render/Koyeb/Railway dynamic $PORT when provided
CMD sh -c 'PORT=${PORT:-80}; sed -ri "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf; sed -ri "s/:80>/:${PORT}>/" /etc/apache2/sites-available/000-default.conf; exec apache2-foreground'
