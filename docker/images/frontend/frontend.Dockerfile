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

FROM node:26-alpine@sha256:c6ad9e9c1d80f6eb607c26b4b0a132ff7a2344fad1c78ea3baa2a7d4c8de6d94 AS frontend

COPY . /var/www/application

WORKDIR /var/www/application/app

RUN npm install
# Remove two tests from read-installed-packages installed by license-checker-rseidelsohn
# Removed due to false positives being reported in SBOM
RUN rm -r /var/www/application/app/node_modules/read-installed-packages/test/fixtures/extraneous-detected
RUN rm -r /var/www/application/app/node_modules/read-installed-packages/test/fixtures/extraneous-dev-dep
# Extend max memory size of old memory section (V8 CLI option)
RUN NODE_OPTIONS="--max-old-space-size=4096" npm run build:force

RUN mkdir -p /var/www/application/licenses
RUN /var/www/application/app/node_modules/license-checker-rseidelsohn/bin/license-checker-rseidelsohn.js --csv --customPath /var/www/application/docker/images/frontend/assets/license-checker-format.json --out /var/www/application/licenses/javascript-licenses.csv
# Remove first line as those are column names
RUN sed -i '1d' /var/www/application/licenses/javascript-licenses.csv
