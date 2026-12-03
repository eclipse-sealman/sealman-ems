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

/**
 * Usage:
 * php build-php-license.php "8.5.12".
 *
 * Prepares manual license CSV file when known license is the same as current downloaded PHP license from Github
 */
$dir = '/var/www/application/licenses';
$version = $argv[1];
$description = 'A popular general-purpose scripting language that is especially suited to web development. Fast, flexible and pragmatic, PHP powers everything from your blog to the most popular websites in the world.';

function fail(string $error): void
{
    fwrite(STDERR, $error.PHP_EOL);
    exit(1);
}

function quote(string $text): string
{
    return '"'.str_replace('"', '""', $text).'"';
}

// Download current PHP license from GitHub
$url = "https://raw.githubusercontent.com/php/php-src/refs/tags/php-{$version}/LICENSE";
$current = @file_get_contents($url);
if (false === $current) {
    fail("Could not download $url");
}

file_put_contents("$dir/current-php-license.txt", $current);

// Compare with known license. Fail when different
$known = file_get_contents("$dir/known-php-license.txt");
if ($known !== $current) {
    fail('PHP license differs from known-php-license.txt');
}

// Ensure that a license type we know exists in the license content
$knownType = file_get_contents("$dir/known-php-license-type.txt");
if (!str_contains($current, $knownType)) {
    fail('Known license type not found in current PHP license');
}

// Append the row to the manual licenses CSV
$row = implode(',', [
    quote("php@{$version}"),
    quote('php'),
    quote($version),
    quote($knownType),
    quote($description),
    quote($known),
]);

file_put_contents("$dir/manual-licenses.csv", $row, FILE_APPEND);
