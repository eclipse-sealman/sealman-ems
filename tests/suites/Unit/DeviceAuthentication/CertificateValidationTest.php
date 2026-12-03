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

namespace Tests\Suites\Unit\DeviceAuthentication;

use App\Helper\CertificateValidation;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Tests\Utilities\DeviceCommunicationAbstract\Trait\X509CertificateFixtureTrait;

/**
 * Testing App\Helper\CertificateValidation - the stateless crypto checks shared by the certificate
 * based device authentication pipeline (X509 / mTLS / mTLS-SCEP).
 *
 * Both methods are pure (real PEM in, bool out) and reach straight into ext-openssl / phpseclib, so
 * real CA / leaf / CRL material is minted in-process via X509CertificateFixtureTrait rather than
 * mocked. Full pipeline wiring is covered by DeviceX509CredentialsPassportFactoryTest and the
 * DeviceCommunication authentication integration tests.
 */
#[Group('full')]
#[Group('smoke')]
#[Group('Unit')] // To be used in CI parallel tests
class CertificateValidationTest extends TestCase
{
    use X509CertificateFixtureTrait;

    private CertificateValidation $certificateValidation;

    protected function setUp(): void
    {
        $this->certificateValidation = new CertificateValidation();
    }

    public function testIdenticalCertificateMatchesItself(): void
    {
        $ca = $this->makeCa();
        $certificate = $this->makeCert($ca, ['key' => $this->reusableKey(), 'scheme' => 'pkcs1']);

        $this->assertTrue($this->certificateValidation->isSameCertificates($certificate, $certificate));
    }

    /**
     * @return array<string, array{first: 'valid'|'garbage'|'armoredGarbage', second: 'valid'|'garbage'|'armoredGarbage'}>
     */
    public static function unparseableProvider(): array
    {
        return [
            'firstUnparseable' => ['first' => 'garbage', 'second' => 'valid'],
            'secondUnparseable' => ['first' => 'valid', 'second' => 'garbage'],
            'secondArmoredGarbage' => ['first' => 'valid', 'second' => 'armoredGarbage'],
        ];
    }

    #[DataProvider('unparseableProvider')]
    public function testIsSameCertificatesRejectsUnparseableInput(string $first, string $second): void
    {
        $ca = $this->makeCa();
        $valid = $this->makeCert($ca, ['key' => $this->reusableKey(), 'scheme' => 'pkcs1']);
        $armoredGarbage = "-----BEGIN CERTIFICATE-----\n".base64_encode('not-a-der-certificate')."\n-----END CERTIFICATE-----\n";

        $resolve = static fn (string $token): string => match ($token) {
            'valid' => $valid,
            'garbage' => 'definitely-not-a-certificate',
            'armoredGarbage' => $armoredGarbage,
            default => throw new \LogicException("Unexpected token: {$token}"),
        };

        $this->assertFalse($this->certificateValidation->isSameCertificates($resolve($first), $resolve($second)));
    }

    public function testIsSameCertificatesRejectsDifferentSerialNumber(): void
    {
        $ca = $this->makeCa();
        $key = $this->reusableKey();
        $first = $this->makeCert($ca, ['key' => $key, 'serial' => '1000', 'scheme' => 'pkcs1']);
        $second = $this->makeCert($ca, ['key' => $key, 'serial' => '2000', 'scheme' => 'pkcs1']);

        $this->assertFalse($this->certificateValidation->isSameCertificates($first, $second));
    }

    public function testIsSameCertificatesRejectsDifferentSubject(): void
    {
        $ca = $this->makeCa();
        $key = $this->reusableKey();
        $first = $this->makeCert($ca, ['key' => $key, 'cn' => 'device-1', 'scheme' => 'pkcs1']);
        $second = $this->makeCert($ca, ['key' => $key, 'cn' => 'device-2', 'scheme' => 'pkcs1']);

        $this->assertFalse($this->certificateValidation->isSameCertificates($first, $second));
    }

    public function testIsSameCertificatesRejectsDifferentIssuer(): void
    {
        $key = $this->reusableKey();
        $first = $this->makeCert($this->makeCa(['cn' => 'CA One']), ['key' => $key, 'scheme' => 'pkcs1']);
        $second = $this->makeCert($this->makeCa(['cn' => 'CA Two']), ['key' => $key, 'scheme' => 'pkcs1']);

        $this->assertFalse($this->certificateValidation->isSameCertificates($first, $second));
    }

    public function testIsSameCertificatesRejectsDifferentSignatureType(): void
    {
        $ca = $this->makeCa();
        $key = $this->reusableKey();
        $first = $this->makeCert($ca, ['key' => $key, 'digest' => 'sha256', 'scheme' => 'pkcs1']);
        $second = $this->makeCert($ca, ['key' => $key, 'digest' => 'sha512', 'scheme' => 'pkcs1']);

        $this->assertFalse($this->certificateValidation->isSameCertificates($first, $second));
    }

    public function testIsSameCertificatesRejectsExpiredCertificate(): void
    {
        $ca = $this->makeCa();
        $expired = $this->makeCert($ca, [
            'key' => $this->reusableKey(),
            'scheme' => 'pkcs1',
            'notBefore' => '-10 days',
            'notAfter' => '-1 day',
        ]);

        $this->assertFalse($this->certificateValidation->isSameCertificates($expired, $expired));
    }

    public function testIsSameCertificatesRejectsNotYetValidCertificate(): void
    {
        $ca = $this->makeCa();
        $notYetValid = $this->makeCert($ca, [
            'key' => $this->reusableKey(),
            'scheme' => 'pkcs1',
            'notBefore' => '+1 day',
            'notAfter' => '+10 days',
        ]);

        $this->assertFalse($this->certificateValidation->isSameCertificates($notYetValid, $notYetValid));
    }

    /**
     * @return array<string, array{
     *     certificate: 'valid'|'expired'|'notYetValid'|'wrongCa',
     *     validateCrl: bool,
     *     crl: 'empty'|'revokesTarget'|'wrongSigner'|null,
     *     ca: 'valid'|'expired',
     *     expected: bool
     * }>
     */
    public static function signedByCaProvider(): array
    {
        return [
            'validNoCrl' => ['certificate' => 'valid', 'validateCrl' => false, 'crl' => null, 'ca' => 'valid', 'expected' => true],
            'expiredCa' => ['certificate' => 'valid', 'validateCrl' => false, 'crl' => null, 'ca' => 'expired', 'expected' => false],
            'expiredCertificate' => ['certificate' => 'expired', 'validateCrl' => false, 'crl' => null, 'ca' => 'valid', 'expected' => false],
            'notYetValidCertificate' => ['certificate' => 'notYetValid', 'validateCrl' => false, 'crl' => null, 'ca' => 'valid', 'expected' => false],
            'wrongCaSignature' => ['certificate' => 'wrongCa', 'validateCrl' => false, 'crl' => null, 'ca' => 'valid', 'expected' => false],
            'crlEnabledButNull' => ['certificate' => 'valid', 'validateCrl' => true, 'crl' => null, 'ca' => 'valid', 'expected' => false],
            'crlEmptyCertificateNotRevoked' => ['certificate' => 'valid', 'validateCrl' => true, 'crl' => 'empty', 'ca' => 'valid', 'expected' => true],
            'crlRevokesCertificate' => ['certificate' => 'valid', 'validateCrl' => true, 'crl' => 'revokesTarget', 'ca' => 'valid', 'expected' => false],
            'crlNotSignedByCa' => ['certificate' => 'valid', 'validateCrl' => true, 'crl' => 'wrongSigner', 'ca' => 'valid', 'expected' => false],
        ];
    }

    #[DataProvider('signedByCaProvider')]
    public function testIsCertificateValidAndSignedByCa(string $certificate, bool $validateCrl, ?string $crl, string $ca, bool $expected): void
    {
        $targetSerial = '4242';

        $signingCa = 'expired' === $ca
            ? $this->makeCa(['cn' => 'Expired CA', 'notBefore' => '-10 days', 'notAfter' => '-1 day'])
            : $this->makeCa(['cn' => 'Signing CA']);

        $certificateContent = match ($certificate) {
            'valid' => $this->makeCert($signingCa, ['serial' => $targetSerial, 'scheme' => 'pss']),
            'expired' => $this->makeCert($signingCa, ['serial' => $targetSerial, 'scheme' => 'pss', 'notBefore' => '-10 days', 'notAfter' => '-1 day']),
            'notYetValid' => $this->makeCert($signingCa, ['serial' => $targetSerial, 'scheme' => 'pss', 'notBefore' => '+1 day', 'notAfter' => '+10 days']),
            'wrongCa' => $this->makeCert($this->makeCa(['cn' => 'Unrelated CA']), ['serial' => $targetSerial, 'scheme' => 'pss']),
            default => throw new \LogicException("Unexpected certificate: {$certificate}"),
        };

        $crlContent = match ($crl) {
            null => null,
            'empty' => $this->makeCrl($signingCa),
            'revokesTarget' => $this->makeCrl($signingCa, [$targetSerial]),
            'wrongSigner' => $this->makeCrl($signingCa, ['9999'], ['signWith' => $this->makeCa(['cn' => 'Rogue CA'])]),
            default => throw new \LogicException("Unexpected crl: {$crl}"),
        };

        $this->assertSame(
            $expected,
            $this->certificateValidation->isCertificateValidAndSignedByCa(
                certificateContent: $certificateContent,
                caContent: $signingCa['cert'],
                validateCrl: $validateCrl,
                crlContent: $crlContent,
            ),
        );
    }
}
