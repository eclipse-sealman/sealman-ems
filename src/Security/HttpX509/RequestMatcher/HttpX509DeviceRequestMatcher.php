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

namespace App\Security\HttpX509\RequestMatcher;

use App\Entity\DeviceType;
use App\Security\AbstractAuthenticationRequestMatcher;

class HttpX509DeviceRequestMatcher extends AbstractAuthenticationRequestMatcher
{
    public function isAuthenticationMethodValid(DeviceType $deviceType, ?bool $isFirmwareSecured = null): bool
    {
        // Not handling unsecured firmware, doesn't matter deviceType settings
        if (false === $isFirmwareSecured) {
            return false;
        }

        // Single source of truth for "which methods this firewall serves" - see AuthenticationMethod::certificateBased()
        return $deviceType->getAuthenticationMethod()?->isCertificateBased() ?? false;
    }
}
