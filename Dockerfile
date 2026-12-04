# -----------------------------------------------------------------------------
# Stage 1: Compilación del frontend Vue 3 + Vite -> /backend/public/app
# -----------------------------------------------------------------------------
FROM node:20-alpine AS frontend-builder

WORKDIR /app
COPY frontend/package*.json ./frontend/
RUN cd frontend && npm ci

COPY frontend ./frontend
RUN mkdir -p backend/public/app && cd frontend && npm run build

# -----------------------------------------------------------------------------
# Stage 2: Runtime PHP 8.3 + CodeIgniter 4 sirviendo API (/api/*) y SPA (/app)
# -----------------------------------------------------------------------------
FROM php:8.3-cli

RUN apt-get update && apt-get install -y --no-install-recommends \
        libicu-dev \
        libzip-dev \
        unzip \
        git \
    && docker-php-ext-install intl mysqli pdo_mysql zip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY backend/composer.json backend/composer.lock ./backend/
RUN cd backend && composer install --no-dev --optimize-autoloader --no-interaction --no-scripts

COPY backend ./backend
COPY --from=frontend-builder /app/backend/public/app ./backend/public/app

RUN mkdir -p backend/writable/cache backend/writable/logs backend/writable/session backend/writable/uploads backend/public/uploads \
    && chmod -R 777 backend/writable backend/public/uploads

ENV CI_ENVIRONMENT=production

EXPOSE 8080

CMD ["sh", "-c", "php -S 0.0.0.0:${PORT:-8080} -t backend/public backend/public/router.php"]
