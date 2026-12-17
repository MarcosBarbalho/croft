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

# Node (mesma major do serviço `node`), usado pelos browser tests do Pest
COPY --from=node:24-bookworm-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=node:24-bookworm-slim /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s ../lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s ../lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx

# Playwright + Chromium para os browser tests do Pest.
# A versão DEVE ser a mesma de "playwright" no package.json.
# Fixada em 1.59.1 (versão do pest-plugin-browser 4.3.1): a partir de alguma versão
# posterior, `playwright run-server` encerra quando o stdin fecha, e o Pest o inicia
# com stdin fechado. Só atualizar junto com o plugin e rodando `make browser`.
ARG PLAYWRIGHT_VERSION=1.59.1
ENV PLAYWRIGHT_BROWSERS_PATH=/ms-playwright
RUN npx -y "playwright@${PLAYWRIGHT_VERSION}" install --with-deps chromium \
    && rm -rf /var/lib/apt/lists/* /root/.npm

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
