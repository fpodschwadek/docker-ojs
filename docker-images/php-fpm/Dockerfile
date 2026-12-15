# check=skip=InvalidDefaultArgInFrom
# The line above has to stay first. It turns off a warning about the missing default versions.
#
# Versions are set in .env and passed in by docker-compose.yml. There are deliberately
# no defaults here, so that .env stays the only place to edit them.
ARG PHP_VERSION
ARG ALPINE_VERSION
ARG COMPOSER_VERSION

# COPY --from cannot use variables, so the Composer image needs a named stage.
FROM composer/composer:${COMPOSER_VERSION}-bin AS composer


# Download OJS in a separate stage to keep the archive out of the final image.
FROM alpine:${ALPINE_VERSION} AS ojs

# ARGs declared before the first FROM are only visible to FROM itself, so anything
# needed during the build has to be declared inside its stage.
ARG OJS_VERSION

# This is PKP's release package, not the source code from GitHub. It already contains
# all vendor files (Composer dependencies, submodules and compiled JavaScript).
ADD https://pkp.sfu.ca/ojs/download/ojs-${OJS_VERSION}.tar.gz /tmp/ojs.tar.gz

# The code belongs to root, so that a compromised PHP process cannot change it. OJS only
# needs to write to cache/ and public/. 82 is the ID of www-data in the PHP image.
RUN mkdir /ojs \
    && tar -xzf /tmp/ojs.tar.gz -C /ojs --strip-components=1 --no-same-owner \
    && chown -R 82:82 /ojs/cache /ojs/public

# Add the plugins listed in plugins.txt.
COPY install-plugins.sh plugins.txt /tmp/
RUN sh /tmp/install-plugins.sh /tmp/plugins.txt /ojs/plugins


FROM php:${PHP_VERSION}-fpm-alpine${ALPINE_VERSION}

# PHP extensions needed by OJS which are not part of the base image. They all come with
# the PHP source code. PIE refuses to install such extensions in the official PHP images
# and refers to docker-php-ext-install. Use PIE for third-party extensions (see CLAUDE.md).
#
# - bcmath, ftp, gd, intl, zip: required by the Composer packages in lib/pkp
# - pdo_mysql: database access for MariaDB and MySQL
# - mysqli: the OJS installer only offers MariaDB and MySQL if this is loaded
# - xsl: XML transformations in OJS (lib/pkp/classes/xslt)
#
# icu-data-full provides all languages for intl, by default there is only English.
#
# Package versions are not pinned: Alpine removes old versions from its repositories,
# which would break the build. The Alpine version determines them anyway.
# hadolint ignore=DL3018
RUN apk add --no-cache \
        freetype \
        icu-data-full \
        icu-libs \
        libjpeg-turbo \
        libpng \
        libxslt \
        libzip \
    && apk add --no-cache --virtual .build-deps \
        freetype-dev \
        icu-dev \
        libjpeg-turbo-dev \
        libpng-dev \
        libxslt-dev \
        libzip-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath \
        ftp \
        gd \
        intl \
        mysqli \
        pdo_mysql \
        xsl \
        zip \
    && apk del --no-network .build-deps

# /var/www/files is for submission files, which must be outside of the web root. Mount a
# volume there and set "files_dir = /var/www/files" in config.inc.php.
#
# The base image makes /var/www/html writable for everyone, with the sticky bit set. This
# would allow PHP to add files to the web root, and it keeps the OJS installer from saving
# a mounted config.inc.php that belongs to a different user.
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && install -d -o www-data -g www-data -m 0750 /var/www/files \
    && chown root:root /var/www/html \
    && chmod 0755 /var/www/html

COPY ojs.ini $PHP_INI_DIR/conf.d/ojs.ini

COPY --from=composer /composer /usr/bin/composer
COPY --chmod=0755 create-config.sh /usr/local/bin/create-config
COPY --chmod=0755 register-plugins.php /usr/local/bin/register-plugins
COPY --from=ojs /ojs /var/www/html

# Stop the build if a PHP extension is missing (exit code 2). Exit code 1 is accepted: it
# means that a package does not officially allow this PHP version, e.g. 8.5 (see .env).
RUN composer check-platform-reqs --no-dev --working-dir=lib/pkp || [ $? -eq 1 ]

# Run everything without root privileges, including commands started by "docker exec".
# 82 is the ID of www-data.
USER 82:82
