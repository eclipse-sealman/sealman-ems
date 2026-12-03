# Copyright (c) 2025 Contributors to the Eclipse Foundation.
#
# See the NOTICE file(s) distributed with this work for additional
# information regarding copyright ownership.
#
# This program and the accompanying materials are made available under the
# terms of the Apache License, Version 2.0 which is available at
# https://www.apache.org/licenses/LICENSE-2.0
#
# SPDX-License-Identifier: Apache-2.0

FROM php:8.5.13-fpm-alpine@sha256:1712c76e2d29b8a3e966642fb120b02fa0c72616f8dc667b54ccd26e582d7856 AS core_php_license

COPY /docker/images/core/assets/licenses /var/www/application/licenses

RUN php /var/www/application/licenses/build-php-license.php "${PHP_VERSION}"

FROM php:8.5.13-fpm-alpine@sha256:1712c76e2d29b8a3e966642fb120b02fa0c72616f8dc667b54ccd26e582d7856

COPY --from=core_php_license "/var/www/application/licenses/manual-licenses.csv" "/var/www/application/licenses/manual-licenses.csv"

RUN apk add --no-cache \ 
    # WWW server
    nginx \ 
    # Monitor and control processes
    s6-overlay \ 
    # Shell (i.e. brings array support for scripts)
    bash \ 
    # Includes mysqldump
    mysql-client \
    # Adds missing caching_sha2_password.so which fixes support caching_sha2_password as authentication method
    mariadb-connector-c \
    # Support for timezone on alpine. Utilized by TZ environmental variable
    tzdata \ 
    # Required by gd 
    libpng-dev \
    # Required by intl
    icu-dev \
    # Required by zip
    libzip-dev\ 
    # Lets Encrypt client, used to automatically obtain and renew certificates for HTTPS support.
    acme.sh\ 
    # Data compression used by maintenance scripts. Also required by zip
    zip\
    # Log rotate
    logrotate\
    # Install required PHP extentions
    && docker-php-ext-install pdo_mysql gd intl zip

RUN --mount=type=bind,source=/docker/images/core/assets/licenses/licenses-apk-dump.php,target=/var/www/application/licenses/licenses-apk-dump.php \
    php /var/www/application/licenses/licenses-apk-dump.php
