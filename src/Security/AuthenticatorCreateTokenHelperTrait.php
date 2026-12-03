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

namespace App\Security;

use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;

/**
 * Shared createToken() for the device authenticators (HttpBasic / HttpDigest / HttpX509).
 *
 * Extracted into its own trait so the three authenticators reuse one implementation without pulling
 * in the rest of DeviceAuthenticatorHelperTrait, which several of them do not need.
 */
trait AuthenticatorCreateTokenHelperTrait
{
    public function createToken(Passport $passport, string $firewallName): TokenInterface
    {
        // Resolve the user once - getUser() walks the passport badges on every call
        $user = $passport->getUser();

        return new UsernamePasswordToken($user, $firewallName, $user->getRoles());
    }
}
