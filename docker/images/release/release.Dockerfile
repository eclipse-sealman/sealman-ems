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

FROM ${REGISTRY_IMAGE}-app:${VERSION}

# An ARG instruction goes out of scope at the end of the build stage where it was defined. FROM defines new build stage
ARG VERSION

LABEL version=${VERSION}
LABEL description="SEALMAN EMS v${VERSION}"

ENV APP_VERSION=$VERSION
