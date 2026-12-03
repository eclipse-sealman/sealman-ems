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

use App\Entity\Certificate;
use App\Entity\DeviceMTlsAuthentication;
use App\Entity\DeviceType;
use App\Enum\AuthenticationMethod;
use App\Enum\CrlType;
use App\Model\DeviceMTlsCredential;
use App\Model\DeviceX509Credential;
use App\Model\DeviceX509CredentialCollection;
use App\Service\Helper\CertificateManagerTrait;
use App\Service\Helper\DeviceAuthenticationManagerTrait;
use App\Service\Helper\DeviceCommunicationFactoryTrait;
use App\Service\Helper\HttpClientTrait;
use Carve\ApiBundle\Service\Helper\EntityManagerTrait;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;

/**
 * Resolves the ordered DeviceX509CredentialCollection candidate list for the current request,
 * based on the resolved DeviceType's AuthenticationMethod (X509 / MTLS / MTLS_SCEP). Consumed by the
 * certificate-based authentication pipeline through DeviceX509CredentialsPassportFactory.
 */
class DeviceX509CredentialResolver
{
    use CertificateManagerTrait;
    use DeviceAuthenticationManagerTrait;
    use DeviceCommunicationFactoryTrait;
    use EntityManagerTrait;
    use HttpClientTrait;

    protected const DEFAULT_CRL_URL_TIMEOUT = 5;

    public function resolve(): DeviceX509CredentialCollection
    {
        $deviceX509CredentialCollection = new DeviceX509CredentialCollection();

        // Request and DeviceType are read once here and threaded into the add* helpers as arguments,
        // so the helpers do not each re-fetch them from the manager and PHPStan keeps the non-null
        // narrowing from the guard below.
        $request = $this->deviceAuthenticationManager->getRequest();
        $deviceType = $this->deviceAuthenticationManager->getDeviceType();
        $authenticationMethod = $deviceType?->getAuthenticationMethod();
        if (!$request || !$deviceType || !$authenticationMethod) {
            return $deviceX509CredentialCollection;
        }

        match ($authenticationMethod) {
            AuthenticationMethod::X509 => $this->addX509Credential($deviceX509CredentialCollection, $request, $deviceType),
            AuthenticationMethod::MTLS => $this->addMTlsCredential($deviceX509CredentialCollection, $deviceType),
            AuthenticationMethod::MTLS_SCEP => $this->addMTlsScepCredential($deviceX509CredentialCollection, $deviceType),
            // The request matcher only routes certificate methods here, so this is a guard, not an expected path
            default => throw new BadCredentialsException('Invalid authentication method.'),
        };

        return $deviceX509CredentialCollection;
    }

    /**
     * Adds the mTLS-SCEP candidate built from the DeviceType's SCEP credential certificate type.
     */
    protected function addMTlsScepCredential(DeviceX509CredentialCollection $deviceX509CredentialCollection, DeviceType $deviceType): void
    {
        $certificateType = $deviceType->getDeviceTypeCertificateTypeMTlsScepAuthentication();
        if (!$certificateType) {
            return;
        }

        try {
            $caCertificateContent = $this->certificateManager->getCaCertificateForCertificateType($certificateType);
            if (null === $caCertificateContent) {
                return;
            }

            $crlContent = $this->certificateManager->getCrlContentForCertificateType($certificateType);
        } catch (\Throwable $exception) {
            // Fail closed on any CA/CRL retrieval error with no candidate added the pipeline returns 401 instead
            // of letting the exception escape as a 500. There is no output channel here to report it.
            return;
        }

        $deviceX509CredentialCollection->add(new DeviceMTlsCredential(
            caCertificateContent: $caCertificateContent,
            validateCrl: true,
            crlContent: $crlContent,
        ));
    }

    /**
     * Adds one mTLS candidate per DeviceMTlsAuthentication row linked to the DeviceType.
     */
    protected function addMTlsCredential(DeviceX509CredentialCollection $deviceX509CredentialCollection, DeviceType $deviceType): void
    {
        $queryBuilder = $this->getRepository(DeviceMTlsAuthentication::class)->createQueryBuilder('da');
        $queryBuilder->andWhere(':deviceType MEMBER OF da.deviceTypes');
        $queryBuilder->setParameter('deviceType', $deviceType);

        $deviceMTlsAuthentications = $queryBuilder->getQuery()->getResult();

        foreach ($deviceMTlsAuthentications as $deviceMTlsAuthentication) {
            $caCertificateContent = $deviceMTlsAuthentication->getCertificateCa();
            // This should be handled by validators keeping it for code safety
            if (null === $caCertificateContent) {
                continue;
            }

            // Returning the [flag, content] pair keeps a single
            // exhaustive switch with one explicit guard for unexpected/null types.
            [$validateCrl, $crlContent] = match ($deviceMTlsAuthentication->getCrlType()) {
                CrlType::URL => [true, $this->getCrlContentFromUrl($deviceMTlsAuthentication->getCertificateCrlUrl(), $deviceMTlsAuthentication->getCertificateCrlUrlTimeout(), $deviceMTlsAuthentication->getCertificateCrlUrlVerifyServerSslCertificate() ?? true)],
                CrlType::PEM => [true, $deviceMTlsAuthentication->getCertificateCrl()],
                CrlType::NONE => [false, null],
                // Unexpected CRL type or null - should be caught by validators, guarded here for safety
                default => throw new BadCredentialsException('Invalid CRL type.'),
            };

            $deviceX509CredentialCollection->add(new DeviceMTlsCredential(
                caCertificateContent: $caCertificateContent,
                validateCrl: $validateCrl,
                crlContent: $crlContent,
            ));
        }
    }

    /**
     * Adds the X.509 candidate: the device's own stored credential certificate, if it has one.
     */
    protected function addX509Credential(DeviceX509CredentialCollection $deviceX509CredentialCollection, Request $request, DeviceType $deviceType): void
    {
        $deviceCertificateContent = $this->resolveDeviceCredentialCertificateContent($request, $deviceType);

        if ($deviceCertificateContent) {
            $deviceX509CredentialCollection->add(new DeviceX509Credential($deviceCertificateContent));
        }

        $deviceCertificateContent = $this->resolveDeviceCredentialCertificateContentFallback($request, $deviceType);

        if ($deviceCertificateContent) {
            $deviceX509CredentialCollection->add(new DeviceX509Credential($deviceCertificateContent));
        }
    }

    /**
     * PEM of the certificate stored for this device under the DeviceType's credential certificate type,
     * or null when the DeviceType has no credential certificate type, the request maps to no device, or
     * no certificate row exists yet.
     */
    protected function resolveDeviceCredentialCertificate(Request $request, DeviceType $deviceType): ?Certificate
    {
        $deviceTypeCertificateType = $deviceType->getDeviceTypeCertificateTypeCredential();
        if (!$deviceTypeCertificateType) {
            return null;
        }

        $device = $this->deviceCommunicationFactory->getRequestedDevice($request);
        if (!$device) {
            return null;
        }

        $certificate = $this->getRepository(Certificate::class)->findOneBy([
            'certificateType' => $deviceTypeCertificateType,
            'device' => $device,
        ]);
        if (!$certificate) {
            return null;
        }

        return $certificate;
    }

    /**
     * PEM of the certificate stored for this device under the DeviceType's credential certificate type,
     * or null when the DeviceType has no credential certificate type, the request maps to no device, or
     * no certificate row exists yet.
     */
    protected function resolveDeviceCredentialCertificateContent(Request $request, DeviceType $deviceType): ?string
    {
        $certificate = $this->resolveDeviceCredentialCertificate($request, $deviceType);
        if (!$certificate) {
            return null;
        }

        return $this->certificateManager->getCertificate($certificate);
    }

    /**
     * PEM of the certificate stored for this device under the DeviceType's credential certificate type,
     * or null when the DeviceType has no credential certificate type, the request maps to no device, or
     * no certificate row exists yet.
     */
    protected function resolveDeviceCredentialCertificateContentFallback(Request $request, DeviceType $deviceType): ?string
    {
        $certificate = $this->resolveDeviceCredentialCertificate($request, $deviceType);
        if (!$certificate) {
            return null;
        }

        return $this->certificateManager->getCertificateFallback($certificate);
    }

    protected function getCrlContentFromUrl(?string $crlUrl = null, ?int $timeout = null, bool $verifyServerSslCertificate = true): ?string
    {
        if (null === $crlUrl) {
            return null;
        }

        $timeout ??= self::DEFAULT_CRL_URL_TIMEOUT;

        try {
            $response = $this->httpClient->request('GET', $crlUrl, [
                'max_duration' => $timeout,
                'timeout' => $timeout,
                'verify_peer' => $verifyServerSslCertificate,
                'verify_host' => $verifyServerSslCertificate,
            ]);
            // $response is asynchronous, calling getStatusCode() will force waiting for entire response
            $statusCode = $response->getStatusCode();

            if (200 !== $statusCode) {
                return null;
            }

            return $response->getContent();
        } catch (\Throwable $exception) {
            // Fail closed on any transport/HTTP error: a null CRL makes the certificate count as
            // unverifiable, so authentication fails rather than the exception escaping as a 500.
            return null;
        }
    }
}
