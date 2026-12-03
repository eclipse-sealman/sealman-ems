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

use App\Entity\DeviceSecret;
use App\Entity\User;
use App\Enum\CredentialsSource;
use App\Model\DeviceCredential;
use App\Model\DeviceCredentialCollection;
use App\Model\ResolvedDeviceCredentials;
use App\Security\DeviceAuthenticatorHelperTrait;
use App\Service\Helper\DeviceAuthenticationManagerTrait;
use Symfony\Component\HttpFoundation\Request;

/**
 * Resolves which credentials to try for the current request, based on the resolved
 * DeviceType's CredentialsSource. Used by the password-based (Basic/Digest)
 * authentication pipeline, via DeviceCredentialsPassportFactory.
 */
class DeviceCredentialResolver
{
    use DeviceAuthenticatorHelperTrait;
    use DeviceAuthenticationManagerTrait;

    public function resolve(): ResolvedDeviceCredentials
    {
        $request = $this->deviceAuthenticationManager->getRequest();
        $credentialsSource = $this->deviceAuthenticationManager->getDeviceType()?->getCredentialsSource();

        if (null === $request || null === $credentialsSource) {
            return new ResolvedDeviceCredentials();
        }

        return match ($credentialsSource) {
            CredentialsSource::USER => new ResolvedDeviceCredentials(deviceUser: $this->resolveDeviceUser()),
            CredentialsSource::SECRET => new ResolvedDeviceCredentials(
                credentials: $this->resolveSecretCollection($request),
            ),
            CredentialsSource::BOTH => new ResolvedDeviceCredentials(
                credentials: $this->resolveSecretCollection($request),
                deviceUser: $this->resolveDeviceUser(),
            ),
            CredentialsSource::USER_IF_SECRET_MISSING => $this->resolveUserIfSecretMissing($request),
        };
    }

    private function resolveSecretCollection(Request $request): ?DeviceCredentialCollection
    {
        $deviceSecret = $this->getCredentialsDeviceSecret($request);

        return null === $deviceSecret ? null : $this->buildSecretCollection($deviceSecret);
    }

    private function resolveUserIfSecretMissing(Request $request): ResolvedDeviceCredentials
    {
        $deviceSecret = $this->getCredentialsDeviceSecret($request);
        if (null === $deviceSecret) {
            return new ResolvedDeviceCredentials(deviceUser: $this->resolveDeviceUser());
        }

        $deviceUser = null;
        if ($deviceSecret->getFallbackEnabled() && null === $deviceSecret->getFallbackSecretValue()) {
            $deviceUser = $this->resolveDeviceUser();
        }

        return new ResolvedDeviceCredentials(
            credentials: $this->buildSecretCollection($deviceSecret),
            deviceUser: $deviceUser,
        );
    }

    /**
     * DeviceSecret's main value and fallback value (if set) each become their own ordered candidate.
     */
    private function buildSecretCollection(DeviceSecret $deviceSecret): DeviceCredentialCollection
    {
        $collection = new DeviceCredentialCollection();

        $secretValue = $this->getCredentialsDeviceSecretValue($deviceSecret);
        if (null !== $secretValue) {
            $collection->add(new DeviceCredential($deviceSecret->getSecretName(), $secretValue));
        }

        $fallbackSecretValue = $this->getCredentialsDeviceFallbackSecretValue($deviceSecret);
        if (null !== $fallbackSecretValue) {
            $collection->add(new DeviceCredential($deviceSecret->getSecretName(), $fallbackSecretValue));
        }

        return $collection;
    }

    /**
     * Returns the device User (exists and is roleDevice) for the request's identifier, otherwise null.
     */
    private function resolveDeviceUser(): ?User
    {
        $username = $this->deviceAuthenticationManager->getUserIdentifier();
        if (null === $username || '' === $username) {
            return null;
        }

        return $this->getRepository(User::class)->findOneBy(['username' => $username, 'roleDevice' => true]);
    }
}
