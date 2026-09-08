FROM php:8.2-apache

ENV APACHE_DOCUMENT_ROOT=/var/www/html \
    APP_ENV=production

# The application uses PDO MySQL. Composer and curl are included for dependency installation and healthchecks.
RUN apt-get update \
    && apt-get install -y --no-install-recommends curl \
    && docker-php-ext-install pdo_mysql \
    && a2enmod headers rewrite \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2.7 /usr/bin/composer /usr/bin/composer

WORKDIR ${APACHE_DOCUMENT_ROOT}

# Copy dependency metadata first so Docker can reuse this layer between source changes.
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --prefer-dist \
    --optimize-autoloader

# Keep the repository layout intact because the frontend uses application-relative paths.
COPY index.html ./
COPY application ./application
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf

RUN chown -R www-data:www-data ${APACHE_DOCUMENT_ROOT} \
    && find ${APACHE_DOCUMENT_ROOT} -type d -exec chmod 755 {} \; \
    && find ${APACHE_DOCUMENT_ROOT} -type f -exec chmod 644 {} \;

EXPOSE 80

HEALTHCHECK --interval=30s --timeout=5s --start-period=10s --retries=3 \
    CMD curl --fail http://localhost/index.html || exit 1

CMD ["apache2-foreground"]
