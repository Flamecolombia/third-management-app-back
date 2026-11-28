# Imagen base con PHP y Apache
FROM php:8.2-apache

# Instalar extensiones necesarias para Laravel y dependencias del sistema
RUN apt-get update && apt-get install -y \
    libzip-dev \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    libsqlite3-dev \
    unzip \
    git \
    curl \
    vim \
    firebird-dev \
    libfbclient2 \
    && docker-php-ext-install \
    pdo \
    pdo_mysql \
    mysqli \
    mbstring \
    exif \
    pcntl \
    bcmath \
    zip \
    pdo_sqlite \
    pdo_firebird \
    && docker-php-source delete \
    && rm -rf /var/lib/apt/lists/*

# Setear el nombre del servidor globalmente
RUN echo "ServerName localhost" >> /etc/apache2/apache2.conf

# Habilitar mod_rewrite para Laravel
RUN a2enmod rewrite

# Configuración de VirtualHost de Apache
COPY docker/apache/vhost.conf /etc/apache2/sites-available/000-default.conf

# Instalar Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Definir carpeta de trabajo
WORKDIR /var/www/html

# Copiar el proyecto Laravel dentro del contenedor
COPY . /var/www/html

# Asignar permisos correctos para que Apache pueda escribir en storage y bootstrap/cache
RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache || true