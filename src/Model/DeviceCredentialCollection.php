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

declare(strict_types=1);

namespace App\Model;

/**
 * Ordered collection of DeviceCredential candidates. Order matters —
 * DeviceCredentialsPassportFactory tries entries in order and stops at the first one that verifies.
 */
class DeviceCredentialCollection extends \IteratorIterator
{
    /** @var \ArrayIterator<int|string, DeviceCredential> */
    private \ArrayIterator $innerIterator;

    public function __construct(DeviceCredential ...$deviceCredentials)
    {
        $this->innerIterator = new \ArrayIterator($deviceCredentials);
        parent::__construct($this->innerIterator);
    }

    public function current(): ?DeviceCredential
    {
        return parent::current();
    }

    public function add(DeviceCredential $deviceCredential): void
    {
        $this->innerIterator->append($deviceCredential);
    }
}
