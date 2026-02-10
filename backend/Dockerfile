FROM yiisoftware/yii2-php:8.1-apache

RUN docker-php-ext-enable xdebug

# Change document root for Apache
RUN sed -i -e 's|/app/web|/app|g' /etc/apache2/sites-available/000-default.conf
