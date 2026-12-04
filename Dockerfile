# CTRU FHIR Facade: single image that runs the API and the test suite.
FROM php:8.4-cli-alpine

# pdo_sqlite, mbstring, dom and tokenizer ship with the official image.
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

# Dependencies first, so code edits do not invalidate this cached layer.
COPY composer.json composer.lock ./
RUN composer install --no-interaction --prefer-dist --no-scripts --no-autoloader

COPY . .
# Strip Windows line endings from the startup script in case an editor added them.
RUN composer dump-autoload --optimize \
    && sed -i 's/\r$//' docker/entrypoint.sh \
    && chmod +x docker/entrypoint.sh

EXPOSE 8000
ENTRYPOINT ["docker/entrypoint.sh"]
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
