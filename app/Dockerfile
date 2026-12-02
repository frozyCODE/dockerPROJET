ARG PHP_VERSION=8.2
ARG LEED_VERSION=v1.9.2

# on recupere le code de leed (etape jetee apres)
FROM alpine:3.20 AS source
ARG LEED_VERSION
RUN apk add --no-cache curl tar \
 && mkdir /leed \
 && curl -fsSL "https://github.com/LeedRSS/Leed/archive/refs/tags/${LEED_VERSION}.tar.gz" \
    | tar -xz --strip-components=1 -C /leed

# base php + apache avec les extensions qu'il faut pour leed
FROM php:${PHP_VERSION}-apache AS base
COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions mysqli gd zip
WORKDIR /var/www/html
COPY --from=source --chown=www-data:www-data /leed/ /var/www/html/

# install auto : constant.php lit la bdd dans le .env, install-leed.php cree les tables
# et le compte admin au demarrage, donc install.php sert plus a rien
COPY --chown=www-data:www-data constant.php /var/www/html/constant.php
COPY install-leed.php /usr/local/bin/install-leed.php
RUN rm /var/www/html/install.php

# update.json = liste des patchs sql deja faits par leed, il doit survivre aux changements
# de version donc c'est un lien vers un volume. le reste du code vient de l'image
RUN mkdir -p /var/lib/leed \
 && chown www-data:www-data /var/lib/leed \
 && ln -s /var/lib/leed/update.json /var/www/html/updates/update.json

# apache sur 8080 car en non-root on peut pas utiliser le port 80
RUN sed -i 's/^Listen 80$/Listen 8080/' /etc/apache2/ports.conf \
 && sed -i 's/<VirtualHost \*:80>/<VirtualHost *:8080>/' /etc/apache2/sites-available/000-default.conf
EXPOSE 8080

# prod
FROM base AS prod
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
USER www-data

# dev : erreurs affichees + xdebug
FROM base AS dev
RUN mv "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini" \
 && install-php-extensions xdebug
USER www-data
