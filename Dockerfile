FROM php:8.2-apache

# Dependencias del sistema necesarias para compilar la extensión zip
RUN apt-get update && apt-get install -y \
    libzip-dev \
    unzip \
    && docker-php-ext-install zip

# Extensiones necesarias (mysqli/pdo_mysql para la BD, zip para composer)
RUN docker-php-ext-install mysqli pdo pdo_mysql

# Habilitar mod_rewrite (por si usas USE_URLREWRITE)
RUN a2enmod rewrite

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Permitir que .htaccess funcione
RUN sed -ri -e 's!AllowOverride None!AllowOverride All!g' /etc/apache2/apache2.conf