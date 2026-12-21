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
FROM php:8.6.1-fpm-alpine@sha256:c4b07d9447585a52c9a8436ef86b416be68c9ba69cc6cfc174ad5a274be76499 AS scep

RUN mkdir -p /var/www/application/bin
COPY /docker/images/scep/assets/scep.c /var/www/application/bin/

WORKDIR /var/www/application/bin

RUN apk add --no-cache \
    # C++ compiler
    gcc \
    # C++ compiler libstd headers
    g++ \
    # openssl library headers
    openssl-dev
RUN gcc scep.c -o scep -lcrypto

