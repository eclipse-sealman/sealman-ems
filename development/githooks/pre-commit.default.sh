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

# Default pre-commit hook script that runs PHPStan and PHP CS Fixer check
# They verify ALL files, not only those committed. This is intended as PHPStan should analyse whole project always
#
# Requires manual installation. Link this file to .git/hooks/pre-commit
# cd .git/hooks && ln -s ../../development/githooks/pre-commit.default.sh pre-commit

CS_LOG="pre-commit-cs.log"
STAN_LOG="pre-commit-stan.log"

# Run checks in parallel. Silence standard output for readability
composer cs:check -- --show-progress=none 2>/dev/null > $CS_LOG &
CS_PID=$!

composer stan:check -- --no-progress 2>/dev/null > $STAN_LOG &
STAN_PID=$!

wait $CS_PID; CS_EXIT=$?
wait $STAN_PID; STAN_EXIT=$?

# For better readability show error summary at the top of output (for VSC)
if [ $CS_EXIT -ne 0 ]; then
    echo "pre-commit: PHP CS Fixer check failed"
fi

if [ $STAN_EXIT -ne 0 ]; then
    echo "pre-commit: PHPStan check failed"
fi

if [ $CS_EXIT -ne 0 ]; then
    echo ""
    echo "pre-commit: PHP CS Fixer check output. Log also in $CS_LOG"
    cat $CS_LOG
    echo ""
fi

if [ $STAN_EXIT -ne 0 ]; then
    echo ""
    echo "pre-commit: PHPStan check output. Log also in $STAN_LOG"
    cat $STAN_LOG
    echo ""
fi

# For better readability show error summary at the bottom of output (for command line)
if [ $CS_EXIT -ne 0 ]; then
    echo "pre-commit: PHP CS Fixer check failed"
fi

if [ $STAN_EXIT -ne 0 ]; then
    echo "pre-commit: PHPStan check failed"
fi

if [ $CS_EXIT -ne 0 ]; then
    exit 1
fi

if [ $STAN_EXIT -ne 0 ]; then
    exit 1
fi