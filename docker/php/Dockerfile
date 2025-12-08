FROM php:8.3-cli

# Install system deps for composer & sqlite
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
       git \
       unzip \
       zip \
       libzip-dev \
       libsqlite3-dev \
       sqlite3 \
    && docker-php-ext-install pdo pdo_sqlite pdo_mysql \
    && rm -rf /var/lib/apt/lists/*

# Install Composer
ENV COMPOSER_ALLOW_SUPERUSER=1
RUN php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');" \
  && php composer-setup.php --install-dir=/usr/local/bin --filename=composer \
  && php -r "unlink('composer-setup.php');"

WORKDIR /app

# Default to bash so container can be used interactively
CMD ["bash"]
