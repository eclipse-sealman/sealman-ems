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
 * One mTLS / mTLS-SCEP candidate (a trusted CA, optionally with a CRL) built by
 * DeviceX509CredentialResolver and verified in order by DeviceX509CredentialsPassportFactory.
 */
class DeviceMTlsCredential implements DeviceX509CredentialInterface
{
    public function __construct(private string $caCertificateContent, private bool $validateCrl = false, private ?string $crlContent = null)
    {
    }

    public function getCaCertificateContent(): string
    {
        return $this->caCertificateContent;
    }

    public function getValidateCrl(): bool
    {
        return $this->validateCrl;
    }

    public function getCrlContent(): ?string
    {
        return $this->crlContent;
    }
}
