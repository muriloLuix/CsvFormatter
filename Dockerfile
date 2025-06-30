FROM php:8.2-apache

# Instala extensões necessárias do Laravel e ferramentas básicas
RUN apt-get update && apt-get install -y \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libzip-dev \
    zip \
    unzip \
    git \
    curl \
    libonig-dev \
    libxml2-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo pdo_mysql mbstring zip gd

# Instala o Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Copia o projeto para o container
COPY . /var/www/html/

# Ajusta permissões das pastas de cache e logs
RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache \
    && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

# Define diretório de trabalho
WORKDIR /var/www/html/

# Instala Node.js e compila assets com Vite
RUN curl -fsSL https://deb.nodesource.com/setup_18.x | bash - \
    && apt-get install -y nodejs \
    && npm install \
    && npm run build \
    && cp -r public/build /var/www/html/public/build

# Instala dependências PHP e gera caches
RUN composer install --no-dev --optimize-autoloader \
    && php artisan config:cache \
    && php artisan route:cache

# Habilita mod_rewrite do Apache
RUN a2enmod rewrite

# Copia configuração do Apache personalizada
COPY .render/vhost.conf /etc/apache2/sites-available/000-default.conf

# Expõe a porta padrão do Apache
EXPOSE 80