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

use App\Enum\AuthenticationMethod;
use App\Helper\CertificateValidation;
use App\Model\DeviceMTlsCredential;
use App\Model\DeviceX509Credential;
use App\Security\UserProvider\DeviceUserProvider;
use App\Service\Helper\DeviceAuthenticationManagerTrait;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;

/**
 * Builds the Passport for the certificate-based (X509 / mTLS / mTLS-SCEP) authentication pipeline,
 * trying each DeviceX509CredentialResolver::resolve() candidate in order and stopping at the first
 * one the presented certificate verifies against.
 */
class DeviceX509CredentialsPassportFactory
{
    use DeviceAuthenticationManagerTrait;

    public function __construct(
        private DeviceX509CredentialResolver $deviceX509CredentialResolver,
        private CertificateValidation $certificateValidation,
        private DeviceUserProvider $deviceUserProvider,
    ) {
    }

    public function createPassport(string $requestedCertificateContent): Passport
    {
        foreach ($this->deviceX509CredentialResolver->resolve() as $deviceX509Credential) {
            $verified = match (true) {
                $deviceX509Credential instanceof DeviceMTlsCredential => $this->verifyMTlsCertificate($requestedCertificateContent, $deviceX509Credential),
                $deviceX509Credential instanceof DeviceX509Credential => $this->verifyX509Certificate($requestedCertificateContent, $deviceX509Credential),
                default => throw new BadCredentialsException('Unsupported credential type.'),
            };

            if ($verified) {
                return $this->createSelfValidatingPassport();
            }
        }

        throw new BadCredentialsException('Invalid credentials.');
    }

    /**
     * Returns the loader for the fixed per-method credential account (deviceX509Credential /
     * deviceMTlsCredential / deviceMTlsScepCredential) that RoleVoter authorises on.
     *
     * The match returns the DeviceUserProvider method as a first-class callable
     */
    protected function resolveUserLoader(): callable
    {
        return match ($this->deviceAuthenticationManager->getDeviceType()?->getAuthenticationMethod()) {
            AuthenticationMethod::X509 => $this->deviceUserProvider->loadDeviceX509User(...),
            AuthenticationMethod::MTLS => $this->deviceUserProvider->loadDeviceMTlsUser(...),
            AuthenticationMethod::MTLS_SCEP => $this->deviceUserProvider->loadDeviceMTlsScepUser(...),
            default => throw new BadCredentialsException('Invalid authentication method.'),
        };
    }

    protected function verifyMTlsCertificate(string $requestedCertificateContent, DeviceMTlsCredential $deviceX509Credential): bool
    {
        return $this->certificateValidation->isCertificateValidAndSignedByCa(
            certificateContent: $requestedCertificateContent,
            caContent: $deviceX509Credential->getCaCertificateContent(),
            validateCrl: $deviceX509Credential->getValidateCrl(),
            crlContent: $deviceX509Credential->getCrlContent()
        );
    }

    protected function verifyX509Certificate(string $requestedCertificateContent, DeviceX509Credential $deviceX509Credential): bool
    {
        return $this->certificateValidation->isSameCertificates($requestedCertificateContent, $deviceX509Credential->getCertificateContent());
    }

    /**
     * Creates a SelfValidatingPassport for an already verified certificate, using the user identifier
     * resolved from the presented certificate's subject CN and forcing the per-method user provider.
     */
    protected function createSelfValidatingPassport(): Passport
    {
        return new SelfValidatingPassport(
            new UserBadge($this->deviceAuthenticationManager->getUserIdentifier(), $this->resolveUserLoader()),
        );
    }
}
