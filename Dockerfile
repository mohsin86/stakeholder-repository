# ---- Stage 1: build front-end assets ----
# public/build is gitignored, so without this stage every page fails with
# "Vite manifest not found" — the compiled CSS/JS has to be produced here.
FROM node:22-alpine AS assets

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY vite.config.js tailwind.config.js postcss.config.js ./
COPY resources ./resources

RUN npm run build

# ---- Base PHP image ----
# Must be 8.3+: composer.json requires "php": "^8.3", so php:8.2 fails install.
FROM php:8.3-cli

# Install system dependencies and PHP extensions Laravel typically needs.
# libpq-dev + pdo_pgsql are required to talk to Render's managed Postgres.
RUN apt-get update && apt-get install -y \
    git \
    curl \
    zip \
    unzip \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    libzip-dev \
    libpq-dev \
    && docker-php-ext-install pdo pdo_mysql pdo_pgsql mbstring exif pcntl bcmath gd zip \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Set working directory
WORKDIR /var/www/html

# Copy application code
COPY . .

# Install PHP dependencies (no dev dependencies for production)
RUN composer install --no-dev --optimize-autoloader --no-interaction

# Bring in the compiled assets from the Node stage
COPY --from=assets /app/public/build ./public/build

# Set permissions for storage and cache
RUN chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

# Cache Laravel config/routes/views at build time (safe to skip if it fails)
RUN php artisan config:clear

# Render provides the port to bind to via $PORT
EXPOSE 10000

# Migrate, optionally seed the demo data, then start Laravel's built-in server
# on Render's assigned port.
#
# Seeding is opt-in via SEED_DEMO_DATA=true because a container only ever ran
# migrations, so the demo account never existed in production and logging in
# failed with "These credentials do not match our records". Both seeders use
# updateOrCreate, so re-running on every boot is idempotent and won't duplicate
# rows or clobber edits to existing ones.
CMD php artisan config:cache && \
    php artisan migrate --force && \
    if [ "$SEED_DEMO_DATA" = "true" ]; then php artisan db:seed --force; fi && \
    php artisan serve --host=0.0.0.0 --port=${PORT:-10000}
