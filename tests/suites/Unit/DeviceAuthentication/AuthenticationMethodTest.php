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

use App\Enum\AuthenticationMethod;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Testing App\Enum\AuthenticationMethod::certificateBased() / ::isCertificateBased() - the single
 * source of truth for which methods the certificate-based device firewall serves, consumed by
 * HttpX509DeviceRequestMatcher, DeviceX509CredentialResolver and DeviceX509CredentialsPassportFactory.
 */
#[Group('full')]
#[Group('smoke')]
#[Group('Unit')] // To be used in CI parallel tests
class AuthenticationMethodTest extends TestCase
{
    public function testCertificateBasedListsExactlyTheCertificateMethodsInOrder(): void
    {
        $this->assertSame(
            [AuthenticationMethod::X509, AuthenticationMethod::MTLS, AuthenticationMethod::MTLS_SCEP],
            AuthenticationMethod::certificateBased(),
        );
    }

    /**
     * @return array<string, array{method: AuthenticationMethod, expected: bool}>
     */
    public static function isCertificateBasedProvider(): array
    {
        return [
            'none' => ['method' => AuthenticationMethod::NONE, 'expected' => false],
            'basic' => ['method' => AuthenticationMethod::BASIC, 'expected' => false],
            'digest' => ['method' => AuthenticationMethod::DIGEST, 'expected' => false],
            'x509' => ['method' => AuthenticationMethod::X509, 'expected' => true],
            'mTls' => ['method' => AuthenticationMethod::MTLS, 'expected' => true],
            'mTlsScep' => ['method' => AuthenticationMethod::MTLS_SCEP, 'expected' => true],
        ];
    }

    #[DataProvider('isCertificateBasedProvider')]
    public function testIsCertificateBased(AuthenticationMethod $method, bool $expected): void
    {
        $this->assertSame($expected, $method->isCertificateBased());
    }
}
