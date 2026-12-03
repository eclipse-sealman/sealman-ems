#!/bin/bash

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

# No expiry-checking here - that's renew-self-signed-certificate.sh's job.
# $1 - Certificate output path
# $2 - Private key output path
# $3 - openssl req config file path
# $4 - [optional] Validity in days. Default is 90

# $1 - Text to echo as info (i.e. "Processing parameter")
function echoInfo {
    echo "$(date '+%Y-%m-%d %H:%M:%S') [Info] OpenSSL: $1"
}

# $1 - Text to echo as error (i.e. "Processing parameter")
function echoError {
    echo "$(date '+%Y-%m-%d %H:%M:%S') [Error] OpenSSL: $1"
}

crtFile="$1"
keyFile="$2"
opensslConfig="$3"
days="${4:-90}"

if [ -z "$crtFile" ] || [ -z "$keyFile" ] || [ -z "$opensslConfig" ]; then
    echo "Usage: $(basename "$0") <crtFile> <keyFile> <opensslConfigFile> [days]" >&2
    exit 1
fi

if [ ! -d "$(dirname "$crtFile")" ] ; then
    echoInfo "Creating $(dirname "$crtFile") folder"
    mkdir -p "$(dirname "$crtFile")"
fi

if [ ! -d "$(dirname "$keyFile")" ] ; then
    echoInfo "Creating $(dirname "$keyFile") folder"
    mkdir -p "$(dirname "$keyFile")"
fi

echoInfo "Generating self-signed SSL certificate at $crtFile"

output=$(openssl req -x509 -nodes -newkey rsa:4096 -sha256 -days "$days" \
    -keyout "$keyFile" \
    -out "$crtFile" \
    -config "$opensslConfig" 2>&1)

if [ $? -ne 0 ]; then
    echoError "Error generating self-signed certificate: $output"
    exit 1
fi

chmod 600 "$keyFile"
chmod 644 "$crtFile"

