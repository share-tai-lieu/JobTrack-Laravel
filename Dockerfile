FROM composer:2.11.4
RUN apk add --no-cache libpq postgresql-dev && docker-php-ext-install pdo_pgsql
WORKDIR /app
ENTRYPOINT []
CMD ["php","artisan","serve","--host=0.0.0.0","--port=8000","--no-reload"]
