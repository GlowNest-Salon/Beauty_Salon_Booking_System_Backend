# =========================================
# 1. PHP + APACHE BASE IMAGE
# =========================================
FROM php:8.2-apache

# =========================================
# 2. INSTALL SYSTEM DEPENDENCIES
# =========================================
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    zip \
    curl \
    ca-certificates \
    libzip-dev \
    libonig-dev \
    libxml2-dev \
    libicu-dev \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libpq-dev \
    && update-ca-certificates \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install \
        pdo_mysql \
        pdo_pgsql \
        mbstring \
        exif \
        pcntl \
        bcmath \
        gd \
        zip \
        intl \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# =========================================
# 3. INSTALL COMPOSER
# =========================================
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# =========================================
# 4. SET WORKING DIRECTORY
# =========================================
WORKDIR /var/www/html

# =========================================
# 5. COPY LARAVEL APPLICATION
# =========================================
COPY . .

# =========================================
# 6. INSTALL LARAVEL DEPENDENCIES
# =========================================
RUN composer install \
    --no-dev \
    --optimize-autoloader \
    --no-interaction

# =========================================
# 7. CONFIGURE APACHE
# =========================================
RUN a2enmod rewrite

# Configure Apache to listen on Render port
RUN sed -i 's/Listen 80/Listen 10000/' /etc/apache2/ports.conf

# Configure VirtualHost
RUN sed -i 's/<VirtualHost \*:80>/<VirtualHost *:10000>/' \
    /etc/apache2/sites-available/000-default.conf

# Set Laravel public directory as DocumentRoot
RUN sed -i 's|DocumentRoot /var/www/html|DocumentRoot /var/www/html/public|' \
    /etc/apache2/sites-available/000-default.conf

# Enable Laravel .htaccess
RUN printf '<Directory /var/www/html/public>\n\
    AllowOverride All\n\
    Require all granted\n\
</Directory>\n' >> /etc/apache2/sites-available/000-default.conf

# =========================================
# 8. SET LARAVEL PERMISSIONS
# =========================================
RUN chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

# =========================================
# 9. EXPOSE RENDER PORT
# =========================================
EXPOSE 10000

# =========================================
# 10. START LARAVEL APPLICATION
# =========================================
CMD ["sh", "-c", "set -e; php artisan config:cache; php artisan migrate --force; php artisan storage:link || true; exec apache2-foreground"]
