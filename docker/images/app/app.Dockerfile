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

ARG REGISTRY_IMAGE
ARG VERSION

FROM ${REGISTRY_IMAGE}-frontend:${VERSION} AS frontend
FROM ${REGISTRY_IMAGE}-scep:${VERSION} AS scep

FROM ${REGISTRY_IMAGE}-backend:${VERSION}

# Copy compiled frontend into current container
COPY --from=frontend "/var/www/application/public/app" "/var/www/application/public/app"
# Copy generated javascript-licenses.csv file into license folder
COPY --from=frontend "/var/www/application/licenses/javascript-licenses.csv" "/var/www/application/licenses/javascript-licenses.csv"
# Copy compiled scep into current container
COPY --from=scep "/var/www/application/bin/scep" "/var/www/application/bin/scep"

COPY /docker/images/app/assets /
# git tracks only one permission bit which is the owners executable bit. Ensure that logrotate.conf is NOT detected as potentially dangerous mode
RUN chmod 644 /etc/logrotate.d/logrotate.conf

# Default logrotate for nginx is invalid for alpine. It has fixed and included in our logrotate.conf
RUN rm /etc/logrotate.d/nginx

COPY /docker/images/app/entrypoint.sh /
ENTRYPOINT ["/entrypoint.sh"]

# Set s6-overlay as entrypoint 
CMD ["/init"]

WORKDIR /var/www/application
EXPOSE 80 443 18443