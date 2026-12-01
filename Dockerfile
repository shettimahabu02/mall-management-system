
FROM php:8.3-cli

RUN apt-get update && apt-get install -y --no-install-recommends \
    libsqlite3-dev \
    libpq-dev \
    && docker-php-ext-install pdo_sqlite pdo_pgsql \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /app

COPY . /app

RUN mkdir -p /app/data

EXPOSE 10000

CMD ["php", "-S", "0.0.0.0:10000", "-t", "/app"]
