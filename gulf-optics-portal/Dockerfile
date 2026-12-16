FROM php:8.2-cli

ENV TZ=Asia/Karachi

RUN docker-php-ext-install pdo_mysql \
 && ln -snf /usr/share/zoneinfo/$TZ /etc/localtime \
 && echo $TZ > /etc/timezone

COPY docker/php.ini /usr/local/etc/php/conf.d/gulf-optics.ini
WORKDIR /var/www/html
COPY . /var/www/html

RUN chmod +x docker/start.sh \
 && chown -R www-data:www-data /var/www/html

EXPOSE 8080
CMD ["/var/www/html/docker/start.sh"]
