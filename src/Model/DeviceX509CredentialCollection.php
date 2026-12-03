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
 * Ordered collection of DeviceX509CredentialInterface candidates. Order matters —
 * DeviceX509CredentialsPassportFactory tries entries in order and stops at the first one that verifies.
 */
class DeviceX509CredentialCollection extends \IteratorIterator
{
    /** @var \ArrayIterator<int|string, DeviceX509CredentialInterface> */
    private \ArrayIterator $innerIterator;

    public function __construct(DeviceX509CredentialInterface ...$deviceX509Credentials)
    {
        $this->innerIterator = new \ArrayIterator($deviceX509Credentials);
        parent::__construct($this->innerIterator);
    }

    public function current(): ?DeviceX509CredentialInterface
    {
        return parent::current();
    }

    public function add(DeviceX509CredentialInterface $deviceX509Credential): void
    {
        $this->innerIterator->append($deviceX509Credential);
    }
}
