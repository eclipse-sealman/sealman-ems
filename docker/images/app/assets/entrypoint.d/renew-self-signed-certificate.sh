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

# nginx only when the certificate is the one currently in use.
# $1 - Certificate path
# $2 - Private key path
# $3 - openssl req config file path (passed through to generate-self-signed-certificate.sh)
# $4 - [optional] Renewal threshold in seconds. Default is 2 days (172800)
set -e

# $1 - Text to echo as info (i.e. "Processing parameter")
function echoInfo {
    echo "$(date '+%Y-%m-%d %H:%M:%S') [Info] OpenSSL: $1"
}

# $1 - Text to echo as warning (i.e. "Processing parameter")
function echoWarning {
    echo "$(date '+%Y-%m-%d %H:%M:%S') [Warning] OpenSSL: $1"
}

# $1 - Text to echo as error (i.e. "Processing parameter")
function echoError {
    echo "$(date '+%Y-%m-%d %H:%M:%S') [Error] OpenSSL: $1"
}

crtFile="$1"
keyFile="$2"
opensslConfig="$3"
renewThresholdSeconds="${4:-172800}"

if [ -z "$crtFile" ] || [ -z "$keyFile" ] || [ -z "$opensslConfig" ]; then
    echo "Usage: $(basename "$0") <crtFile> <keyFile> <opensslConfigFile> [renewThresholdSeconds]" >&2
    exit 1
fi

if [ ! -f "$crtFile" ] || [ ! -f "$keyFile" ]; then
    echoWarning "Certificate file $crtFile or key file $keyFile does not exist"
    exit 1
fi

if openssl x509 -checkend "$renewThresholdSeconds" -noout -in "$crtFile" > /dev/null 2>&1; then
    echoInfo "Self-signed certificate $crtFile is still valid. Skipping renewal"
    exit 0
fi

echoInfo "Self-signed certificate $crtFile expires within the renewal threshold. Renewing"

bash /entrypoint.d/generate-self-signed-certificate.sh "$crtFile" "$keyFile" "$opensslConfig"

echoInfo "Reloading nginx to apply renewed self-signed certificate"
nginx -s reload
if [ $? -ne 0 ]; then
    echoError "Could not reload nginx (it may not be running)"
    exit 1
fi
