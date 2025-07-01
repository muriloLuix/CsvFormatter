# Etapa 1: Compila os assets com Node
FROM node:18 as nodebuild

# Define diretório de trabalho
WORKDIR /app

# Copia arquivos necessários do frontend
COPY package.json package-lock.json vite.config.js ./
COPY resources ./resources

# Instala dependências e compila assets
RUN npm install && npm run build

# Etapa 2: PHP + Apache + Laravel
FROM php:8.2-apache

# Instala extensões PHP necessárias
RUN apt-get update && apt-get install -y \
    libpng-dev libjpeg-dev libfreetype6-dev libzip-dev zip unzip git curl \
    libonig-dev libxml2-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo pdo_mysql mbstring zip gd

# Instala Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Copia o restante do código Laravel
COPY . /var/www/html/

# Copia os assets buildados
COPY --from=nodebuild /app/public/build /var/www/html/public/build
COPY --from=nodebuild /app/public/build/manifest.json /var/www/html/public/build/manifest.json


# Ajusta permissões
RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache \
    && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

# Define diretório de trabalho
WORKDIR /var/www/html/

# Instala dependências PHP
RUN composer install --no-dev --optimize-autoloader \
    && php artisan config:cache \
    && php artisan route:cache

# Habilita o mod_rewrite
RUN a2enmod rewrite

# Copia a configuração customizada do Apache
COPY .render/vhost.conf /etc/apache2/sites-available/000-default.conf

# Expõe a porta
EXPOSE 80