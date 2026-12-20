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

# Keep the same base image in core docker
FROM php:8.5.13-fpm-alpine@sha256:44e6e071a3462296c66f2ccb1f6fa05a4c089c303ecf69fd43ad0169e111c2ad AS composer

RUN php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
RUN php -r "if (hash_file('sha384', 'composer-setup.php') === 'c8c37e2f8c0204c6b378c28a7894181507c6fd0d4b2d84eea3afa2c0d53b5da2443a7b202cc6134ae01e73d1a32b93a4') { echo 'Installer verified'.PHP_EOL; } else { echo 'Installer corrupt'.PHP_EOL; unlink('composer-setup.php'); exit(1); }"
RUN php composer-setup.php