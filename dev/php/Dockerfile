ARG PHP_VERSION=8.5
FROM mlocati/php-extension-installer:2 AS extensions
FROM composer:2 AS composer
FROM php:${PHP_VERSION}-cli-trixie

COPY --from=extensions /usr/bin/install-php-extensions /usr/local/bin/
COPY --from=composer /usr/bin/composer /usr/local/bin/

# Compile with two jobs, not with one per core: the machine has other work as well.
ENV IPE_PROCESSOR_COUNT=2

RUN apt-get update \
    && apt-get install --yes --no-install-recommends default-mysql-client git rsync unzip \
    && rm -rf /var/lib/apt/lists/* \
    && install-php-extensions bcmath ftp gd intl opcache pdo_mysql soap sockets xsl zip

COPY magento.ini /usr/local/etc/php/conf.d/magento.ini

RUN useradd --create-home --uid 1000 magento \
    && install --directory --owner magento --group magento /magento /module-copy /composer-cache

ENV COMPOSER_CACHE_DIR=/composer-cache \
    PHP_CLI_SERVER_WORKERS=4
USER magento
WORKDIR /magento
HEALTHCHECK NONE
CMD ["sleep", "infinity"]
