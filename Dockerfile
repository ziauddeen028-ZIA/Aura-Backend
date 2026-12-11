FROM php:8.3-apache

# ==========================================
# 1. Install system dependencies
# ==========================================
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    zip \
    curl \
    libpq-dev \
    libzip-dev \
    libxml2-dev \
    libonig-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    && docker-php-ext-configure gd \
        --with-freetype \
        --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        pdo_pgsql \
        pgsql \
        mbstring \
        bcmath \
        exif \
        pcntl \
        zip \
        gd \
        opcache \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# ==========================================
# 2. Enable Apache modules
# ==========================================
RUN a2enmod rewrite headers

# ==========================================
# 3. Install Composer
# ==========================================
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# ==========================================
# 4. Set working directory
# ==========================================
WORKDIR /var/www/html

# ==========================================
# 5. Copy Laravel application
# ==========================================
COPY . .

# ==========================================
# 6. Install production dependencies
# ==========================================
RUN composer install \
    --no-dev \
    --optimize-autoloader \
    --no-interaction \
    --prefer-dist

# ==========================================
# 7. Configure Apache document root
# ==========================================
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public

RUN sed -ri \
    's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' \
    /etc/apache2/sites-available/000-default.conf

# ==========================================
# 8. Configure Apache for Laravel
# ==========================================
RUN printf '<Directory /var/www/html/public>\n\
    Options FollowSymLinks\n\
    AllowOverride All\n\
    Require all granted\n\
</Directory>\n' \
    > /etc/apache2/conf-available/laravel.conf \
    && a2enconf laravel

# ==========================================
# 9. Configure Laravel permissions
# ==========================================
RUN mkdir -p storage/framework/cache \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

# ==========================================
# 10. Expose Render port
# ==========================================
EXPOSE 10000

# ==========================================
# 11. Start Laravel application
# ==========================================
RUN echo 'upload_max_filesize=20M' > /usr/local/etc/php/conf.d/uploads.ini && echo 'post_max_size=25M' >> /usr/local/etc/php/conf.d/uploads.ini && echo 'max_file_uploads=20' >> /usr/local/etc/php/conf.d/uploads.ini
CMD ["sh", "-c", "sed -i \"s/Listen 80/Listen ${PORT:-10000}/\" /etc/apache2/ports.conf && sed -i \"s/<VirtualHost \\*:80>/<VirtualHost *:${PORT:-10000}>/\" /etc/apache2/sites-available/000-default.conf && apache2-foreground"]
