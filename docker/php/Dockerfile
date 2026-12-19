
FROM php:8.4-apache

RUN apt-get update && apt-get install -y \
    git \
    unzip \
    curl \
    libzip-dev \
    libonig-dev \
    libicu-dev \
    libxml2-dev \
    && docker-php-ext-install \
    pdo_mysql \
    mbstring \
    zip \
    intl \
    bcmath \
    dom \
    && rm -rf /var/lib/apt/lists/*

# Enable Apache rewrite
RUN a2enmod rewrite

# Install Composer
COPY --from=composer:2 \
    /usr/bin/composer /usr/bin/composer

# Apache configuration
COPY apache.conf \
    /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html

EXPOSE 80
