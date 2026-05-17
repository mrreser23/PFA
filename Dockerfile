# ============================================
# Stage 1: Build (Composer dependencies)
# ============================================
FROM composer:2.7 AS composer-build

WORKDIR /build

COPY composer.json composer.lock* ./
RUN composer install \
    --no-dev \
    --no-scripts \
    --no-autoloader \
    --prefer-dist \
    --no-interaction

COPY . .
RUN composer dump-autoload --optimize --no-dev

# ============================================
# Stage 2: Final runtime image
# ============================================
FROM php:8.2-cli-alpine AS runtime

# Install system dependencies
RUN apk add --no-cache \
    postgresql-dev \
    libpng-dev \
    libjpeg-turbo-dev \
    freetype-dev \
    curl \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        pdo_pgsql \
        pgsql \
        gd \
        opcache \
        pcntl \
    && rm -rf /var/cache/apk/*

# Copy custom PHP configuration
COPY docker/php.ini /usr/local/etc/php/conf.d/99-custom.ini

# Set working directory
WORKDIR /var/www/html

# Copy application from build stage
COPY --from=composer-build /build /var/www/html

# Create required Laravel directories
RUN mkdir -p \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

# Set permissions
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 775 storage bootstrap/cache

# Expose port 80 (ALB connects here)
EXPOSE 80

# Health check
HEALTHCHECK --interval=30s --timeout=5s --start-period=10s --retries=3 \
    CMD curl -f http://localhost:80/health || exit 1

# Entrypoint: migrate + serve
RUN printf '#!/bin/sh\n\
set -e\n\
\n\
echo "==> Running Laravel optimizations..."\n\
php artisan config:cache || true\n\
php artisan route:cache || true\n\
php artisan view:cache || true\n\
\n\
echo "==> Running database migrations..."\n\
php artisan migrate --force || true\n\
\n\
echo "==> Starting Laravel on port 80..."\n\
exec php artisan serve --host=0.0.0.0 --port=80\n\
' > /entrypoint.sh && chmod +x /entrypoint.sh

ENTRYPOINT ["/entrypoint.sh"]
