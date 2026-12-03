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

use App\Model\DeviceMTlsCredential;
use App\Model\DeviceX509Credential;
use App\Model\DeviceX509CredentialInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Testing the certificate-based credential candidates App\Model\DeviceX509Credential (the device's own
 * stored certificate) and App\Model\DeviceMTlsCredential (a trusted CA, optionally with a CRL). Both
 * are immutable value objects that DeviceX509CredentialsPassportFactory dispatches verification on by
 * concrete type.
 */
#[Group('full')]
#[Group('smoke')]
#[Group('Unit')] // To be used in CI parallel tests
class DeviceX509CredentialModelTest extends TestCase
{
    public function testBothCredentialsAreDeviceX509CredentialInterface(): void
    {
        $this->assertInstanceOf(DeviceX509CredentialInterface::class, new DeviceX509Credential('pem'));
        $this->assertInstanceOf(DeviceX509CredentialInterface::class, new DeviceMTlsCredential('ca-pem'));
    }

    /**
     * @return array<string, array{content: string}>
     */
    public static function certificateContentProvider(): array
    {
        return [
            'pem' => ['content' => '-----BEGIN CERTIFICATE-----abc-----END CERTIFICATE-----'],
            'empty' => ['content' => ''],
        ];
    }

    #[DataProvider('certificateContentProvider')]
    public function testDeviceX509CredentialExposesItsCertificateContent(string $content): void
    {
        $this->assertSame($content, (new DeviceX509Credential($content))->getCertificateContent());
    }

    public function testDeviceMTlsCredentialDefaultsToNoCrlValidation(): void
    {
        $credential = new DeviceMTlsCredential('ca-pem');

        $this->assertSame('ca-pem', $credential->getCaCertificateContent());
        $this->assertFalse($credential->getValidateCrl());
        $this->assertNull($credential->getCrlContent());
    }

    /**
     * @return array<string, array{ca: string, validateCrl: bool, crl: ?string}>
     */
    public static function mTlsCredentialProvider(): array
    {
        return [
            'crlEnabledWithPem' => ['ca' => 'ca-pem', 'validateCrl' => true, 'crl' => 'crl-pem'],
            'crlEnabledWithoutContent' => ['ca' => 'ca-pem', 'validateCrl' => true, 'crl' => null],
            'crlDisabled' => ['ca' => 'ca-pem', 'validateCrl' => false, 'crl' => null],
            'emptyCa' => ['ca' => '', 'validateCrl' => false, 'crl' => null],
        ];
    }

    #[DataProvider('mTlsCredentialProvider')]
    public function testDeviceMTlsCredentialExposesConstructorValues(string $ca, bool $validateCrl, ?string $crl): void
    {
        $credential = new DeviceMTlsCredential($ca, $validateCrl, $crl);

        $this->assertSame($ca, $credential->getCaCertificateContent());
        $this->assertSame($validateCrl, $credential->getValidateCrl());
        $this->assertSame($crl, $credential->getCrlContent());
    }
}
