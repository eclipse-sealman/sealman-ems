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

namespace App\Enum;

enum AuthenticationMethod: string
{
    case NONE = 'none';
    case BASIC = 'basic';
    case DIGEST = 'digest';
    case X509 = 'x509';
    case MTLS = 'mTls';
    case MTLS_SCEP = 'mTlsScep';

    /**
     * The methods served by the single certificate-based device firewall.
     *
     * Kept here so the request matcher, the credential resolver and the passport factory all
     * agree on one definition instead of repeating the same X509/MTLS/MTLS_SCEP list; adding a
     * new certificate method then means touching this one place.
     *
     * @return list<self>
     */
    public static function certificateBased(): array
    {
        return [self::X509, self::MTLS, self::MTLS_SCEP];
    }

    public function isCertificateBased(): bool
    {
        return in_array($this, self::certificateBased(), true);
    }
}
