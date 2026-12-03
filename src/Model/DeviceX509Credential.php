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
 * One X.509 candidate (the device's stored certificate) built by
 * DeviceX509CredentialResolver and verified in order by DeviceX509CredentialsPassportFactory.
 */
class DeviceX509Credential implements DeviceX509CredentialInterface
{
    public function __construct(private string $certificateContent)
    {
    }

    public function getCertificateContent(): string
    {
        return $this->certificateContent;
    }
}
