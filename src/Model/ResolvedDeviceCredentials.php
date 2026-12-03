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

use App\Entity\User;

/**
 * Resolved candidate set for the current device request: an ordered collection of
 * secret-based credentials plus, optionally, the device User to fall back to.
 * DeviceCredentialsPassportFactory consumes this to build the Passport.
 */
class ResolvedDeviceCredentials
{
    private DeviceCredentialCollection $credentials;

    public function __construct(?DeviceCredentialCollection $credentials = null, private ?User $deviceUser = null)
    {
        $this->credentials = $credentials ?? new DeviceCredentialCollection();
    }

    public function getCredentials(): DeviceCredentialCollection
    {
        return $this->credentials;
    }

    public function getDeviceUser(): ?User
    {
        return $this->deviceUser;
    }
}
