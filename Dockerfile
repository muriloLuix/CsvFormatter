# Usa imagem oficial do PHP com Apache e extensões
FROM php:8.2-apache

# Instala dependências e extensões do Laravel
RUN apt-get update && apt-get install -y \
    git curl zip unzip libpq-dev libzip-dev libonig-dev libxml2-dev \
    && docker-php-ext-install pdo pdo_mysql zip

# Instala Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Copia os arquivos do projeto
COPY . /var/www/html/

# Define diretório como raiz do Apache
WORKDIR /var/www/html

# Instala dependências do Laravel
RUN composer install --no-dev --optimize-autoloader \
    && php artisan config:cache \
    && php artisan route:cache

# Habilita mod_rewrite
RUN a2enmod rewrite

# Copia arquivo de configuração do Apache
COPY .render/vhost.conf /etc/apache2/sites-available/000-default.conf

# Expõe a porta padrão
EXPOSE 80