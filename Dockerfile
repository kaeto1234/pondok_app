# Stage 1: Build Vite assets with bounded Node memory to prevent OOM (exit code 137)
FROM node:22-slim AS assets
WORKDIR /app

COPY package.json package-lock.json vite.config.js ./
RUN NODE_OPTIONS="--max-old-space-size=384" npm ci --include=dev --no-audit --no-fund --maxsockets=1

COPY resources ./resources
COPY app ./app
RUN NODE_OPTIONS="--max-old-space-size=384" npm run build

# Stage 2: Runtime image with FrankenPHP (PHP 8.3) + Composer dependencies
FROM dunglas/frankenphp:1-php8.3-alpine

WORKDIR /app

RUN install-php-extensions \
    pdo_mysql \
    mbstring \
    xml \
    curl \
    zip \
    gd \
    bcmath \
    intl \
    opcache \
    pcntl

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Production PHP configuration (allows up to 10MB materi uploads + 2MB PPDB files)
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && { \
        echo "upload_max_filesize=20M"; \
        echo "post_max_size=25M"; \
        echo "memory_limit=256M"; \
    } > "$PHP_INI_DIR/conf.d/99-app.ini"

# Install Composer dependencies first for better Docker layer caching
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts

# Copy application source and compiled Vite assets
COPY . .
COPY --from=assets /app/public/build ./public/build
COPY Caddyfile /etc/caddy/Caddyfile
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh

# Normalize line endings (Windows CRLF -> LF) and make entrypoint executable
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
    && chmod +x /usr/local/bin/entrypoint.sh \
    && php artisan package:discover --ansi

EXPOSE 8080

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
