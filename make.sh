#!/bin/sh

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

help() {
    cat <<EOF
Usage:
  ./make.sh <target> <action> [version]

Target (images):
  composer
  scep
  frontend
  core
  backend
  app
  release
  test

Target (groups):
  bar        backend + app + release
  bfar       backend + frontend + app + release
  all        All images

Actions:
  build      Build target
  retag      Pull and retag target from PREVIOUS_VERSION to VERSION (more in version parameter)
  push       Push target without overwriting existing one

Version:
  VERSION is loaded from .github/metadata/VERSION
  PREVIOUS_VERSION is loaded from .github/metadata/PREVIOUS_VERSION

  (empty)    Use VERSION
  dev        Use VERSION-dev-COMMIT_HASH (retag will use VERSION as PREVIOUS_VERSION)
  <version>  Use explicitly provided version (retag will use VERSION as PREVIOUS_VERSION)

Examples:
  ./make.sh frontend retag
  ./make.sh bar build
  ./make.sh release push 3.5.0-rc2

Build and run images locally for specific task (SMA-1234):
  1. Retag all images from their original VERSION to sma-1234
  ./make.sh all retag sma-1234

  2. Build necessary images based on changes in your code (in this example backend + app + release)
  ./make.sh bar build sma-1234

  3. Run image using docker production deployment
  ./run.sh prod up sma-1234

  Repeat steps 2. and 3. after changing source code.

Alternatively you can use "dev" as [version] instead of "sma-1234", but this will require you to repeat step 1. after committing source code.

Description:
  Builds, retags, or pushes Docker images for the selected target.
EOF
}

error() {
    echo "Error occurred"
}

getImageTag() {
    if [ $1 != "release" ]; then
        echo "${REGISTRY_IMAGE}-$1:${VERSION}"
    else
        echo "${REGISTRY_IMAGE}:${VERSION}"
    fi
}

getPreviousImageTag() {
    if [ $1 != "release" ]; then
        echo "${REGISTRY_IMAGE}-$1:${PREVIOUS_VERSION}"
    else
        echo "${REGISTRY_IMAGE}:${PREVIOUS_VERSION}"
    fi
}

build() {
    # Skip InvalidDefaultArgInFrom check as the build process has to be used with defined ARGs
    docker build --no-cache \
        -t $(getImageTag $1) \
        --build-arg REGISTRY_IMAGE=${REGISTRY_IMAGE} \
        --build-arg VERSION=${VERSION} \
        --build-arg "BUILDKIT_DOCKERFILE_CHECK=skip=InvalidDefaultArgInFrom" \
        -f docker/images/$1/$1.Dockerfile .
}

retag() {
    docker pull $(getPreviousImageTag $1)
    docker tag $(getPreviousImageTag $1) $(getImageTag $1)
}

push() {
    docker manifest inspect $(getImageTag $1) >/dev/null 2>&1
    if [ $? -eq 0 ]; then
        echo "Cannot push $(getImageTag $1) because it already exists"
        exit 1
    fi

    docker push $(getImageTag $1)
}

if [ $# -eq 0 ]; then
    help
    exit 1
fi

IMAGE=$1
ACTION=$2

case "$IMAGE" in
    composer|scep|frontend|core|backend|app|release|test|bar|bfar|all)
        ;;
    *)
        help
        exit 1
        ;;
esac

case "$ACTION" in
    build|retag|push)
        ;;
    *)
        help
        exit 1
        ;;
esac

VERSION=$(cat .github/metadata/VERSION)
PREVIOUS_VERSION=$(cat .github/metadata/PREVIOUS_VERSION)
REGISTRY_IMAGE=$(cat .github/metadata/REGISTRY_IMAGE)

VERSION_ARG=$3

if [ "$VERSION_ARG" = "dev" ]; then
    # Should be the same as on CI
    CI_COMMIT_SHORT_SHA=$(git rev-parse --short=8 HEAD)
    PREVIOUS_VERSION="${VERSION}"
    VERSION="${VERSION}-dev-${CI_COMMIT_SHORT_SHA}"
elif [ -n "$VERSION_ARG" ]; then
    PREVIOUS_VERSION="${VERSION}"
    VERSION="${VERSION_ARG}"
fi

echo "VERSION=$VERSION"
echo "PREVIOUS_VERSION=$PREVIOUS_VERSION"
echo "REGISTRY_IMAGE=$REGISTRY_IMAGE"
echo ""

case "$IMAGE" in
    composer|scep|frontend|core|backend|app|release|test)
        IMAGES="$IMAGE"
        ;;
    bar)
        IMAGES="backend app release"
        ;;
    bfar)
        IMAGES="backend frontend app release"
        ;;
    all)
        IMAGES="composer scep frontend core backend app release test"
        ;;
    *)
        error
        exit 1
        ;;
esac

case "$ACTION" in
    build)
        for LOCAL_IMAGE in $IMAGES
        do
            build $LOCAL_IMAGE
        done
        ;;
    retag)
        for LOCAL_IMAGE in $IMAGES
        do
            retag $LOCAL_IMAGE
        done
        ;;
    push)
        for LOCAL_IMAGE in $IMAGES
        do
            push $LOCAL_IMAGE
        done
        ;;
    *)
        error
        exit 1
        ;;
esac