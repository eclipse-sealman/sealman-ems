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

use App\Entity\DeviceType;
use App\Enum\AuthenticationMethod;
use App\Security\HttpX509\RequestMatcher\HttpX509DeviceRequestMatcher;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Testing App\Security\HttpX509\RequestMatcher\HttpX509DeviceRequestMatcher.
 *
 * The single certificate-based device firewall matches any DeviceType whose AuthenticationMethod is
 * certificate-based (X509 / mTLS / mTLS-SCEP), unless the request is an explicitly unsecured firmware
 * download. The inherited AbstractAuthenticationRequestMatcher::matches() logic (regular +
 * firmware-check paths, DeviceAuthenticationManager population) is identical to the HTTP Basic matcher
 * and covered by HttpBasicDeviceRequestMatcherTest.
 */
#[Group('full')]
#[Group('smoke')]
#[Group('Unit')] // To be used in CI parallel tests
class HttpX509DeviceRequestMatcherTest extends TestCase
{
    /**
     * @return array<string, array{method: ?AuthenticationMethod, isFirmwareSecured: ?bool, expected: bool}>
     */
    public static function authenticationMethodProvider(): array
    {
        return [
            'x509_firmwareNull' => ['method' => AuthenticationMethod::X509, 'isFirmwareSecured' => null, 'expected' => true],
            'mTls_firmwareSecured' => ['method' => AuthenticationMethod::MTLS, 'isFirmwareSecured' => true, 'expected' => true],
            'mTlsScep_firmwareNull' => ['method' => AuthenticationMethod::MTLS_SCEP, 'isFirmwareSecured' => null, 'expected' => true],
            'x509_firmwareExplicitlyUnsecured' => ['method' => AuthenticationMethod::X509, 'isFirmwareSecured' => false, 'expected' => false],
            'basic' => ['method' => AuthenticationMethod::BASIC, 'isFirmwareSecured' => null, 'expected' => false],
            'digest_firmwareSecured' => ['method' => AuthenticationMethod::DIGEST, 'isFirmwareSecured' => true, 'expected' => false],
            'none' => ['method' => AuthenticationMethod::NONE, 'isFirmwareSecured' => null, 'expected' => false],
            'nullMethod' => ['method' => null, 'isFirmwareSecured' => null, 'expected' => false],
        ];
    }

    #[DataProvider('authenticationMethodProvider')]
    public function testIsAuthenticationMethodValid(?AuthenticationMethod $method, ?bool $isFirmwareSecured, bool $expected): void
    {
        $deviceType = new DeviceType();
        $deviceType->setAuthenticationMethod($method);

        $this->assertSame($expected, (new HttpX509DeviceRequestMatcher())->isAuthenticationMethodValid($deviceType, $isFirmwareSecured));
    }
}
