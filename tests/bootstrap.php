<?php

// Copyright (c) 2025 Contributors to the Eclipse Foundation.
//
// See the NOTICE file(s) distributed with this work for additional
// information regarding copyright ownership.
//
// This program and the accompanying materials are made available under the
// terms of the Apache License, Version 2.0 which is available at
// https://www.apache.org/licenses/LICENSE-2.0
//
// SPDX-License-Identifier: Apache-2.0

use Doctrine\Deprecations\Deprecation;
use Symfony\Component\Dotenv\Dotenv;

// When fixing deprecations deduplication is not helpful
Deprecation::withoutDeduplication();

require dirname(__DIR__).'/vendor/autoload.php';
require dirname(__DIR__).'/vendor/autoload_runtime.php';

// Folders tests/fixtures and tests/utilities are loaded by composer autoload-dev

if (file_exists(dirname(__DIR__).'/config/bootstrap.php')) {
    require dirname(__DIR__).'/config/bootstrap.php';
} elseif (method_exists(Dotenv::class, 'bootEnv')) {
    (new Dotenv())->bootEnv(dirname(__DIR__).'/.env');
}
