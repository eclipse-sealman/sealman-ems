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
 * Command `apk info` directly parses /lib/apk/db/installed file
 * It has limited capability of showing the data we need
 * We parse the file ourselves to make it way quicker then executing multiple `apk info` calls.
 */
$out = fopen('/var/www/application/licenses/apk-licenses.csv', 'w');

// Each package is a block separated by a blank line
$blocks = preg_split('/\n\n/', trim(file_get_contents('/lib/apk/db/installed')));

foreach ($blocks as $block) {
    // Collect lines like "P:busybox", "V:1.36.1-r2", "T:...", "L:..."
    preg_match_all('/^([PVTL]):(.*)$/m', $block, $m, PREG_SET_ORDER);

    $f = [];
    foreach ($m as $x) {
        $f[$x[1]] = $x[2];
    }
    if (!isset($f['P'])) {
        continue;
    }

    fputcsv($out, [
        $f['P'].'@'.($f['V'] ?? ''),
        $f['P'],
        $f['V'] ?? '',
        $f['L'] ?? '',
        $f['T'] ?? '',
    ], ',', '"', '');
}

fclose($out);
