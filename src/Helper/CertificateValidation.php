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

namespace App\Helper;

use Carve\ApiBundle\Helper\Arr;
use phpseclib3\File\X509;

/**
 * Stateless certificate checks shared by the certificate-based device authentication pipeline
 * (X509, mTLS, mTLS-SCEP). Registered as a service so it can be reused and unit tested in isolation.
 */
class CertificateValidation
{
    /**
     * Returns true when both PEM certificates describe the same, currently valid certificate
     * (matching identity fields, matching fingerprint, inside the validity window).
     */
    public function isSameCertificates(string $firstCertificateContent, string $secondCertificateContent): bool
    {
        $firstCertificateArray = openssl_x509_parse($firstCertificateContent);
        if (!$firstCertificateArray) {
            return false;
        }

        $secondCertificateArray = openssl_x509_parse($secondCertificateContent);
        if (!$secondCertificateArray) {
            return false;
        }

        $keysToBeChecked = [
            'serialNumber',
            'validFrom_time_t',
            'validTo_time_t',
            'subject.C',
            'subject.ST',
            'subject.L',
            'subject.O',
            'subject.CN',
            'subject.emailAddress',
            'issuer.C',
            'issuer.ST',
            'issuer.L',
            'issuer.O',
            'issuer.CN',
            'issuer.emailAddress',
            'signatureTypeSN',
            'signatureTypeLN',
        ];

        foreach ($keysToBeChecked as $key) {
            if (Arr::get($secondCertificateArray, $key) !== Arr::get($firstCertificateArray, $key)) {
                return false;
            }
        }

        // The loop above already asserted both certificates share validTo_time_t, so checking one is enough
        $certificateValidTo = new \DateTime();
        $certificateValidTo->setTimestamp(Arr::get($firstCertificateArray, 'validTo_time_t', 0));

        if ($certificateValidTo < (new \DateTime())) {
            return false;
        }

        // Same for validFrom_time_t - but here we cannot fall back to timestamp 0, that would read as "valid since 1970"
        if (!Arr::has($firstCertificateArray, 'validFrom_time_t')) {
            return false;
        }

        $certificateValidFrom = new \DateTime();
        $certificateValidFrom->setTimestamp(Arr::get($firstCertificateArray, 'validFrom_time_t'));

        if ($certificateValidFrom >= (new \DateTime())) {
            return false;
        }

        $firstCertificateFingerprint = openssl_x509_fingerprint($firstCertificateContent, Arr::get($firstCertificateArray, 'signatureTypeSN'));
        if (false === $firstCertificateFingerprint) {
            return false;
        }

        $secondCertificateFingerprint = openssl_x509_fingerprint($secondCertificateContent, Arr::get($secondCertificateArray, 'signatureTypeSN'));
        if (false === $secondCertificateFingerprint) {
            return false;
        }

        if ($secondCertificateFingerprint !== $firstCertificateFingerprint) {
            return false;
        }

        return true;
    }

    /**
     * Returns true when the PEM certificate is currently valid, signed by the given CA and,
     * when $validateCrl is set, not listed on the CA-signed CRL.
     */
    public function isCertificateValidAndSignedByCa(string $certificateContent, string $caContent, bool $validateCrl = false, ?string $crlContent = null): bool
    {
        // Validating if CA is not expired
        $x509 = new X509();
        $x509->loadX509($caContent);
        if (true !== $x509->validateDate()) {
            return false;
        }

        $x509 = new X509();
        $x509->loadX509($certificateContent);
        $x509->loadCA($caContent);

        // Validating if certificate is not expired
        if (true !== $x509->validateDate()) {
            return false;
        }

        // Validating if certificate is signed by CA
        if (true !== $x509->validateSignature()) {
            return false;
        }

        // Validating if certificate is not revoked
        if ($validateCrl) {
            if (null === $crlContent) {
                return false;
            }

            $certificateArray = openssl_x509_parse($certificateContent);
            if (!$certificateArray) {
                return false;
            }

            $certificateSerial = Arr::get($certificateArray, 'serialNumber', null);
            if (null === $certificateSerial) {
                return false;
            }

            $x509Crl = new X509();
            $x509Crl->loadCRL($crlContent);
            $x509Crl->loadCA($caContent);

            // Validating if CRL is signed by CA
            if (true !== $x509Crl->validateSignature()) {
                return false;
            }

            $revokedCertificate = $x509Crl->getRevoked($certificateSerial);
            if (false !== $revokedCertificate) {
                return false;
            }
        }

        return true;
    }
}
