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

namespace App\Service;

use App\Model\DeviceCredential;
use App\Security\UserProvider\DeviceUserProvider;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Credentials\CredentialsInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;

/**
 * Builds the Passport for the password-based (Basic/Digest) authentication pipeline,
 * trying each DeviceCredentialResolver::resolve() candidate in order.
 */
class DeviceCredentialsPassportFactory
{
    public function __construct(
        private DeviceCredentialResolver $deviceCredentialResolver,
        private DeviceUserProvider $deviceUserProvider,
    ) {
    }

    public function createPassport(callable $passwordVerifier, CredentialsInterface $userCredentials): Passport
    {
        $resolved = $this->deviceCredentialResolver->resolve();

        foreach ($resolved->getCredentials() as $candidate) {
            if ($passwordVerifier($candidate->getUsername(), $candidate->getPassword())) {
                return $this->createDeviceCredentialPassport($candidate);
            }
        }

        $deviceUser = $resolved->getDeviceUser();
        if (null !== $deviceUser) {
            // User already loaded during resolution — hand it to the badge so the
            // firewall's user provider does not repeat the lookup.
            return new Passport(
                new UserBadge($deviceUser->getUserIdentifier(), static fn () => $deviceUser),
                $userCredentials,
            );
        }

        throw new BadCredentialsException('Invalid credentials');
    }

    /**
     * Creates a SelfValidatingPassport for a device credential that has already been verified.
     *
     * Already verified by $passwordVerifier above, so wrap it without a credentials badge.
     * Forces DeviceUserProvider as the user provider, same as today's createDeviceSecretPassport().
     */
    private function createDeviceCredentialPassport(DeviceCredential $candidate): Passport
    {
        return new SelfValidatingPassport(new UserBadge($candidate->getUsername(), $this->deviceUserProvider->loadDeviceSecretUser(...)));
    }
}
