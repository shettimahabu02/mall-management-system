FROM php:8.3-cli
RUN docker-php-ext-install pdo_sqlite
WORKDIR /app
COPY . /app
RUN mkdir -p /app/data
EXPOSE 10000
CMD ["php", "-S", "0.0.0.0:10000", "-t", "/app"]
