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

helpAndExit() {
    cat <<EOF
Usage:
  ./run.sh    <image> <action> <version> [exec command or cp parameter 1] [cp parameter 2]
  defaults    prod    up       VERSION
  arguments   <image> <action> <version> can be provided in any order
              [exec command] needs to be last

  ./run.sh    help
              to see this message

Image:
  prod
  test

Actions:
  up          Start containers
  upd         Start containers in detached mode (-d)
  logs        Show container logs
  down        Stop and remove containers, networks
  clear       Stop and remove containers, networks and volumes
  bash        Open interactive shell inside application container (exec with /bin/bash)
  exec        Execute command inside application container
  execq       Execute command inside application container in quiet mode
  port        Show exposed application port for 443
  ready       Check container readiness
  cp          Copy files between host and container

Version:
  VERSION is loaded from .github/metadata/VERSION
  PREVIOUS_VERSION is loaded from .github/metadata/PREVIOUS_VERSION

  (empty)    Use VERSION
  dev        Use VERSION-dev-COMMIT_HASH
  <version>  Use explicitly provided version

Exec command:
  Required for "exec" action. Example "php vendor/bin/phpunit --testsuite Unit:IsGrantedOr"

Cp command:
  Required for "cp" action. Example "source_path destination_path"

Examples:
  ./run.sh prod up
  ./run.sh test upd sma-1234
  ./run.sh test exec php vendor/bin/phpunit --group smoke
  ./run.sh prod cp source_path destination_path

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
  Helps manage docker deployments.
EOF
    exit 1
}

error() {
    echo "Error occurred"
}

if [ "$1" = "help" ]; then
    helpAndExit
fi

DEPLOYMENT=""
ACTION=""
VERSION_ARG=""
EXEC_COMMAND=""
CP_PARAM1_COMMAND=""
CP_PARAM2_COMMAND=""

# Handles an argument that does not fit its slot (already filled or unknown):
# for "cp" it is collected as a source/destination parameter,
# otherwise it starts the command for exec/execq (all remaining arguments).
# Usage: handleExtraArgument "$@"
handleExtraArgument() {
    if [ "$ACTION" = "cp" ]; then
        if [ -z "$CP_PARAM1_COMMAND" ]; then
            CP_PARAM1_COMMAND=$1
        elif [ -z "$CP_PARAM2_COMMAND" ]; then
            CP_PARAM2_COMMAND=$1
        fi
    else
        EXEC_COMMAND=$*
    fi
}

# Detect dynamic arguments
while :; do
    ARGUMENT=$1
    if [ -z "$ARGUMENT" ]; then
        break
    fi
    
    if [ -n "$EXEC_COMMAND" ]; then
        break
    fi

    if [ -n "$CP_PARAM1_COMMAND" ] && [ -n "$CP_PARAM2_COMMAND" ]; then
        break
    fi
    
    case "$ARGUMENT" in
        prod|test)
            if [ -z "$DEPLOYMENT" ]; then
                DEPLOYMENT=$ARGUMENT
            else
                handleExtraArgument "$@"
            fi
        ;;
        up|upd|logs|down|clear|bash|exec|execq|port|ready|cp)
            if [ -z "$ACTION" ]; then
                ACTION=$ARGUMENT
            else
                handleExtraArgument "$@"
            fi
        ;;
        dev)
            if [ -z "$VERSION_ARG" ]; then
                VERSION_ARG=$ARGUMENT
            else
                handleExtraArgument "$@"
            fi
        ;;
        # Begins with [0-9].[0-9].[0-9]
        [0-9].[0-9].[0-9]*)
            if [ -z "$VERSION_ARG" ]; then
                VERSION_ARG=$ARGUMENT
            else
                handleExtraArgument "$@"
            fi
        ;;
        *)
            handleExtraArgument "$@"
        ;;
    esac
    
    shift 1
done

# Defaults
if [ -z "$DEPLOYMENT" ]; then
    DEPLOYMENT="prod"
fi

if [ -z "$ACTION" ]; then
    ACTION="up"
fi

VERSION=$(cat .github/metadata/VERSION)
if [ "$VERSION_ARG" = "dev" ]; then
    # Should be the same as on Gitlab CI
    CI_COMMIT_SHORT_SHA=$(git rev-parse --short=8 HEAD)
    VERSION="${VERSION}-dev-${CI_COMMIT_SHORT_SHA}"
    elif [ -n "$VERSION_ARG" ]; then
    VERSION="${VERSION_ARG}"
fi

# Feedback with exec/execq invalid arguments
if [ -n "$EXEC_COMMAND" ] && [ "$ACTION" != "exec" ] && [ "$ACTION" != "execq" ]; then
    helpAndExit
fi

if [ -z "$EXEC_COMMAND" ] && [ "$ACTION" = "exec" ]; then
    helpAndExit
fi

if [ -z "$EXEC_COMMAND" ] && [ "$ACTION" = "execq" ]; then
    helpAndExit
fi

REGISTRY_IMAGE=$(cat .github/metadata/REGISTRY_IMAGE)
VARIABLES=""

case "$DEPLOYMENT" in
    prod)
        VARIABLES="${VARIABLES} APPLICATION_VERSION=${VERSION}"
        VARIABLES="${VARIABLES} APPLICATION_REGISTRY_IMAGE=${REGISTRY_IMAGE}"
        VARIABLES="${VARIABLES} APPLICATION_PORT_MAPPING_80=8082-8182"
        VARIABLES="${VARIABLES} APPLICATION_PORT_MAPPING_443=1443-1445"
        VARIABLES="${VARIABLES} APPLICATION_PORT_MAPPING_18443=18443-18543"
        COMMAND="docker compose -f docker/deployments/production/compose.yaml"
    ;;
    test)
        VARIABLES="${VARIABLES} APPLICATION_VERSION=${VERSION}"
        VARIABLES="${VARIABLES} APPLICATION_REGISTRY_IMAGE=${REGISTRY_IMAGE}-test"
        VARIABLES="${VARIABLES} APPLICATION_PORT_MAPPING_80=8082-8182"
        VARIABLES="${VARIABLES} APPLICATION_PORT_MAPPING_443=1443-1543"
        VARIABLES="${VARIABLES} APPLICATION_PORT_MAPPING_18443=18443-18543"
        VARIABLES="${VARIABLES} APPLICATION_ENV=test"
        VARIABLES="${VARIABLES} APPLICATION_PHP_MEMORY_LIMIT=-1"
        COMMAND="docker compose -f docker/deployments/production/compose.yaml"
    ;;
    *)
        error
        exit 1
    ;;
esac

case "$ACTION" in
    up)
        COMMAND="${COMMAND} up"
    ;;
    upd)
        COMMAND="${COMMAND} up -d"
    ;;
    logs)
        COMMAND="${COMMAND} logs"
    ;;
    down)
        COMMAND="${COMMAND} down"
    ;;
    clear)
        COMMAND="${COMMAND} down --volumes"
    ;;
    bash)
        COMMAND="${COMMAND} exec -i application /bin/bash"
    ;;
    exec | execq)
        COMMAND="${COMMAND} exec -i application $EXEC_COMMAND"
    ;;
    port)
        COMMAND="${COMMAND} port application 443"
    ;;
    cp)
        if [ -z "$CP_PARAM1_COMMAND" ]; then
            echo "[ERROR] Missing cp command parameter 1"
        fi

        if [ -z "$CP_PARAM2_COMMAND" ]; then
            echo "[ERROR] Missing cp command parameter 2"
        fi
        
        COMMAND="${COMMAND} cp $CP_PARAM1_COMMAND $CP_PARAM2_COMMAND"
    ;;
    
    ready)
        TIMESTAMP=$(date -Iseconds)
        RETRIES=0
        MAX_RETRIES=120
        
        echo ""
        
        while [ $RETRIES -lt $MAX_RETRIES ]; do
            if $COMMAND logs --since=$TIMESTAMP application | grep -q "service nginx successfully started"; then
                echo "Application is ready"
                exit 0
            fi
            
            echo "Application is NOT ready yet ($RETRIES/$MAX_RETRIES seconds)"
            RETRIES=$((RETRIES+1))
            sleep 1
        done
        
        echo "Application is NOT ready after $MAX_RETRIES seconds"
        error
        exit 1
    ;;
    *)
        error
        exit 1
    ;;
esac


if [ -n "$VARIABLES" ]; then
    FINAL_COMMAND="env${VARIABLES} $COMMAND"
else
    FINAL_COMMAND="${COMMAND}"
fi

# Not silent command
if [ "$ACTION" != "execq" ]; then
    echo "VERSION=$VERSION"
    echo "REGISTRY_IMAGE=$REGISTRY_IMAGE"
    echo ""
    
    if [ -z "$VARIABLES" ]; then
        echo "${COMMAND}"
    else
        COMMAND_TXT=`echo "$VARIABLES" | sed 's/ /\n/g'`
        echo "env${COMMAND_TXT}\n${COMMAND}"
    fi
    
    echo ""
fi

# Print the final command instead of executing it (used by automatic tests)
if [ -n "$RUN_SH_DRY_RUN" ]; then
    echo "DRY_RUN_COMMAND: ${FINAL_COMMAND}"
    exit 0
fi

$FINAL_COMMAND