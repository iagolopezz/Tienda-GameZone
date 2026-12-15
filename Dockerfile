FROM php:8.2-apache

# Extensión de MongoDB para PHP + Composer
RUN apt-get update && apt-get install -y libssl-dev unzip && rm -rf /var/lib/apt/lists/* \
    && pecl install mongodb && docker-php-ext-enable mongodb
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Librería de MongoDB (fuera de la carpeta web)
WORKDIR /var/www
RUN composer require mongodb/mongodb --no-interaction

# Nunca servir el fichero .env por web
RUN printf '<Files ".env">\n  Require all denied\n</Files>\n' > /etc/apache2/conf-enabled/deny-env.conf

COPY . /var/www/html/
RUN mkdir -p /var/www/html/uploads \
    && chown -R www-data:www-data /var/www/html/uploads /var/www/html/img

EXPOSE 80