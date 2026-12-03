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
use App\Enum\CredentialsSource;
use App\Security\HttpDigest\RequestMatcher\HttpDigestDeviceRequestMatcher;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Testing App\Security\HttpDigest\RequestMatcher\HttpDigestDeviceRequestMatcher.
 *
 * Matches a DIGEST device type that has a (non-null) CredentialsSource configured. The inherited
 * matches() logic is identical to the HTTP Basic matcher and covered by HttpBasicDeviceRequestMatcherTest.
 */
#[Group('full')]
#[Group('smoke')]
#[Group('Unit')] // To be used in CI parallel tests
class HttpDigestDeviceRequestMatcherTest extends TestCase
{
    public static function authenticationMethodProvider(): array
    {
        return [
            'firmwareExplicitlyUnsecured' => ['method' => AuthenticationMethod::DIGEST, 'source' => CredentialsSource::USER, 'isFirmwareSecured' => false, 'expected' => false],
            'digestWithSource_firmwareNull' => ['method' => AuthenticationMethod::DIGEST, 'source' => CredentialsSource::USER, 'isFirmwareSecured' => null, 'expected' => true],
            'digestWithSource_firmwareSecured' => ['method' => AuthenticationMethod::DIGEST, 'source' => CredentialsSource::BOTH, 'isFirmwareSecured' => true, 'expected' => true],
            'digestWithoutSource' => ['method' => AuthenticationMethod::DIGEST, 'source' => null, 'isFirmwareSecured' => null, 'expected' => false],
            'basicMethod' => ['method' => AuthenticationMethod::BASIC, 'source' => CredentialsSource::USER, 'isFirmwareSecured' => null, 'expected' => false],
            'noneMethod' => ['method' => AuthenticationMethod::NONE, 'source' => CredentialsSource::USER, 'isFirmwareSecured' => null, 'expected' => false],
            'x509Method' => ['method' => AuthenticationMethod::X509, 'source' => CredentialsSource::USER, 'isFirmwareSecured' => true, 'expected' => false],
        ];
    }

    #[DataProvider('authenticationMethodProvider')]
    public function testIsAuthenticationMethodValid(AuthenticationMethod $method, ?CredentialsSource $source, ?bool $isFirmwareSecured, bool $expected): void
    {
        $deviceType = new DeviceType();
        $deviceType->setAuthenticationMethod($method);
        $deviceType->setCredentialsSource($source);

        $matcher = new HttpDigestDeviceRequestMatcher();

        $this->assertSame($expected, $matcher->isAuthenticationMethodValid($deviceType, $isFirmwareSecured));
    }
}
