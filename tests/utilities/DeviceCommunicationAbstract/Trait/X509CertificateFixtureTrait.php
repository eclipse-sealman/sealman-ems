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

namespace Tests\Utilities\DeviceCommunicationAbstract\Trait;

use phpseclib3\Crypt\RSA;
use phpseclib3\Crypt\RSA\PrivateKey;
use phpseclib3\File\X509;

/**
 * Mints CA / leaf certificate / CRL PEM material in-process with phpseclib3 for the certificate-based
 * device-authentication unit tests. No openssl CLI, no filesystem, no network - deterministic per call.
 *
 * Signature scheme matters and the two CertificateValidation methods need different schemes:
 *
 *  - 'pkcs1' produces an AlgorithmIdentifier of sha256WithRSAEncryption, so openssl_x509_parse()
 *    reports signatureTypeSN = "RSA-SHA256" (an OpenSSL digest alias) and openssl_x509_fingerprint()
 *    works. CertificateValidation::isSameCertificates() relies on that, so its fixtures use 'pkcs1'.
 *    phpseclib's own signCRL/sign PKCS#1 output does NOT round-trip through validateSignature(), but
 *    isSameCertificates() never verifies the signature so that is irrelevant there.
 *
 *  - 'pss' (phpseclib default) round-trips through phpseclib\File\X509::validateSignature(), which
 *    CertificateValidation::isCertificateValidAndSignedByCa() calls, so its fixtures use 'pss'.
 *    openssl_x509_parse() then reports signatureTypeSN = "RSASSA-PSS" (not an OpenSSL digest alias),
 *    but that method never fingerprints so that is irrelevant there.
 */
trait X509CertificateFixtureTrait
{
    /** @var array<string, PrivateKey> */
    private static array $x509FixtureKeys = [];

    /**
     * A memoised 2048-bit RSA key, so a test that does not care about key identity stays cheap.
     */
    protected function reusableKey(string $name = 'default'): PrivateKey
    {
        return self::$x509FixtureKeys[$name] ??= RSA::createKey(2048);
    }

    /**
     * @param array{cn?: string, scheme?: 'pss'|'pkcs1', digest?: string, notBefore?: string, notAfter?: string, key?: PrivateKey} $options
     *
     * @return array{cert: string, key: PrivateKey}
     */
    protected function makeCa(array $options = []): array
    {
        $options += [
            'cn' => 'Test CA',
            'scheme' => 'pss',
            'digest' => 'sha256',
            'notBefore' => '-1 day',
            'notAfter' => '+1 year',
            'key' => null,
        ];

        $key = $options['key'] ?? RSA::createKey(2048);

        $ca = new X509();
        $ca->setPrivateKey($this->fixtureSignerKey($key, $options['scheme'], $options['digest']));
        $ca->setPublicKey($key->getPublicKey());
        $ca->setDN(['CN' => $options['cn'], 'O' => 'Test Org', 'C' => 'PL']);
        $ca->setStartDate($options['notBefore']);
        $ca->setEndDate($options['notAfter']);
        $ca->setSerialNumber('1', 10);
        $ca->setExtension('id-ce-basicConstraints', ['cA' => true], true);
        $ca->setExtension('id-ce-keyUsage', ['keyCertSign', 'cRLSign'], true);

        $signed = $ca->sign($ca, $ca);

        return ['cert' => $ca->saveX509($signed), 'key' => $key];
    }

    /**
     * @param array{cert: string, key: PrivateKey}                                                                                                                                    $ca
     * @param array{cn?: ?string, serial?: string, scheme?: 'pss'|'pkcs1', digest?: string, notBefore?: string, notAfter?: string, key?: PrivateKey, subject?: array<string, string>} $options
     */
    protected function makeCert(array $ca, array $options = []): string
    {
        $options += [
            'cn' => 'device-1',
            'serial' => '1000',
            'scheme' => 'pkcs1',
            'digest' => 'sha256',
            'notBefore' => '-1 day',
            'notAfter' => '+1 year',
            'key' => null,
            'subject' => [],
        ];

        $key = $options['key'] ?? RSA::createKey(2048);

        $issuer = new X509();
        $issuer->loadX509($ca['cert']);
        $issuer->setPrivateKey($this->fixtureSignerKey($ca['key'], $options['scheme'], $options['digest']));

        $subject = new X509();
        $subject->setPublicKey($key->getPublicKey());

        $dn = ['O' => 'Test Org', 'C' => 'PL'] + $options['subject'];
        if (null !== $options['cn']) {
            $dn['CN'] = $options['cn'];
        }
        $subject->setDN($dn);

        $subject->setStartDate($options['notBefore']);
        $subject->setEndDate($options['notAfter']);
        $subject->setSerialNumber($options['serial'], 10);

        $signed = $subject->sign($issuer, $subject);

        return $subject->saveX509($signed);
    }

    /**
     * @param array{cert: string, key: PrivateKey}                                                          $ca
     * @param list<string>                                                                                  $revokedSerials decimal serial strings
     * @param array{signWith?: array{cert: string, key: PrivateKey}, notBefore?: string, notAfter?: string} $options
     */
    protected function makeCrl(array $ca, array $revokedSerials = [], array $options = []): string
    {
        $options += ['signWith' => null, 'notBefore' => '-1 day', 'notAfter' => '+1 year'];
        $signer = $options['signWith'] ?? $ca;

        $signerX509 = new X509();
        $signerX509->loadX509($signer['cert']);
        $signerX509->setPrivateKey($signer['key']);

        $crl = new X509();
        $crlPem = $crl->saveCRL($crl->signCRL($signerX509, $crl));
        $crl->loadCRL($crlPem);

        if ([] === $revokedSerials) {
            return $crlPem;
        }

        $crl->loadCA($signer['cert']);
        foreach ($revokedSerials as $serial) {
            $crl->setRevokedCertificateExtension($serial, 'id-ce-cRLReasons', 'superseded');
        }
        $crl->setStartDate($options['notBefore']);
        $crl->setEndDate($options['notAfter']);
        $crl->setSerialNumber('2', 10);

        return $crl->saveCRL($crl->signCRL($signerX509, $crl));
    }

    private function fixtureSignerKey(PrivateKey $key, string $scheme, string $digest): PrivateKey
    {
        $key = $key->withHash($digest);

        return 'pkcs1' === $scheme ? $key->withPadding(RSA::SIGNATURE_PKCS1) : $key;
    }
}
