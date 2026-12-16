FROM php:8.2-apache

ENV TZ=Asia/Karachi \
    APACHE_DOCUMENT_ROOT=/var/www/html

RUN docker-php-ext-install pdo_mysql \
 && rm -f /etc/apache2/mods-enabled/mpm_*.load /etc/apache2/mods-enabled/mpm_*.conf \
 && a2enmod mpm_prefork headers \
 && apache2ctl -M \
 && ln -snf /usr/share/zoneinfo/$TZ /etc/localtime && echo $TZ > /etc/timezone

COPY docker/php.ini /usr/local/etc/php/conf.d/gulf-optics.ini
COPY docker/apache.conf /etc/apache2/conf-available/gulf-optics.conf
RUN a2enconf gulf-optics

WORKDIR /var/www/html
COPY . /var/www/html

# The uploads folder is a mounted volume on Railway (empty at first), so keep
# the protective files aside and copy them in at start-up.
RUN mkdir -p /opt/frames-protect \
 && cp uploads/frames/.htaccess uploads/frames/index.php /opt/frames-protect/ \
 && chmod +x docker/start.sh \
 && chown -R www-data:www-data /var/www/html

EXPOSE 8080
CMD ["/var/www/html/docker/start.sh"]
