# Imagem de desenvolvimento/CI do app (PHP 8.3 + Apache).
# Produção roda na Hostinger (LiteSpeed); esta imagem só simula aquele ambiente.
FROM php:8.3-apache-bookworm

ARG UID=1000
ARG GID=1000

# Instalador de extensões (resolve dependências de sistema automaticamente)
COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip mariadb-client \
    && rm -rf /var/lib/apt/lists/* \
    && install-php-extensions \
        pdo_mysql \
        gd \
        imagick \
        intl \
        zip \
        exif \
        bcmath \
        opcache \
        pcntl \
        sockets \
        pcov

# Apache: document root em /public, .htaccess habilitado (como no LiteSpeed da Hostinger)
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
COPY docker/app/apache.conf /etc/apache2/sites-available/000-default.conf
RUN a2enmod rewrite headers

# PHP
RUN cp "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"
COPY docker/app/php.ini "$PHP_INI_DIR/conf.d/zz-app.ini"

# www-data com o mesmo UID/GID do host, para evitar problemas de permissão no bind mount
RUN groupmod -o -g "${GID}" www-data \
    && usermod -o -u "${UID}" -g www-data www-data \
    && chown -R www-data:www-data /var/www

# Diretório do projeto como seguro para o git (bind mount com dono do host)
RUN git config --system --add safe.directory /var/www/html

ENV COMPOSER_HOME=/tmp/composer

WORKDIR /var/www/html
