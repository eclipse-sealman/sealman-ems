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

use App\DeviceCommunication\DeviceCommunicationFactory;
use App\DeviceCommunication\DeviceCommunicationInterface;
use App\Entity\DeviceType;
use App\Enum\AuthenticationMethod;
use App\Enum\CredentialsSource;
use App\Model\DownloadFirmwareUrlModel;
use App\Security\HttpBasic\RequestMatcher\HttpBasicDeviceRequestMatcher;
use App\Service\DeviceAuthenticationManager;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

/**
 * Testing App\Security\HttpBasic\RequestMatcher\HttpBasicDeviceRequestMatcher.
 *
 * Matches a BASIC device type that has a (non-null) CredentialsSource configured. Also covers the
 * inherited AbstractAuthenticationRequestMatcher::matches() (regular + firmware-check paths).
 */
#[Group('full')]
#[Group('smoke')]
#[Group('Unit')] // To be used in CI parallel tests
class HttpBasicDeviceRequestMatcherTest extends TestCase
{
    public static function authenticationMethodProvider(): array
    {
        return [
            'firmwareExplicitlyUnsecured' => ['method' => AuthenticationMethod::BASIC, 'source' => CredentialsSource::USER, 'isFirmwareSecured' => false, 'expected' => false],
            'basicWithSource_firmwareNull' => ['method' => AuthenticationMethod::BASIC, 'source' => CredentialsSource::USER, 'isFirmwareSecured' => null, 'expected' => true],
            'basicWithSource_firmwareSecured' => ['method' => AuthenticationMethod::BASIC, 'source' => CredentialsSource::SECRET, 'isFirmwareSecured' => true, 'expected' => true],
            'basicWithoutSource' => ['method' => AuthenticationMethod::BASIC, 'source' => null, 'isFirmwareSecured' => null, 'expected' => false],
            'digestMethod' => ['method' => AuthenticationMethod::DIGEST, 'source' => CredentialsSource::USER, 'isFirmwareSecured' => null, 'expected' => false],
            'noneMethod' => ['method' => AuthenticationMethod::NONE, 'source' => CredentialsSource::USER, 'isFirmwareSecured' => null, 'expected' => false],
            'x509Method' => ['method' => AuthenticationMethod::X509, 'source' => CredentialsSource::USER, 'isFirmwareSecured' => true, 'expected' => false],
        ];
    }

    #[DataProvider('authenticationMethodProvider')]
    public function testIsAuthenticationMethodValid(AuthenticationMethod $method, ?CredentialsSource $source, ?bool $isFirmwareSecured, bool $expected): void
    {
        $matcher = new HttpBasicDeviceRequestMatcher();

        $this->assertSame($expected, $matcher->isAuthenticationMethodValid($this->deviceType($method, $source), $isFirmwareSecured));
    }

    public function testMatchesRegularRequestReturnsFalseWhenNoDeviceType(): void
    {
        $dam = new DeviceAuthenticationManager();
        $dcf = $this->createMock(DeviceCommunicationFactory::class);
        $dcf->method('getRequestedDeviceType')->willReturn(null);

        $matcher = $this->matcher($dcf, $dam);

        $this->assertFalse($matcher->matches(Request::create('/api/hms/configuration')));
        $this->assertNull($dam->getRequest());
        $this->assertNull($dam->getDeviceType());
    }

    public function testMatchesRegularRequestReturnsFalseWhenMethodInvalid(): void
    {
        $dam = new DeviceAuthenticationManager();
        $dcf = $this->createMock(DeviceCommunicationFactory::class);
        $dcf->method('getRequestedDeviceType')->willReturn($this->deviceType(AuthenticationMethod::DIGEST, CredentialsSource::USER));

        $matcher = $this->matcher($dcf, $dam);

        $this->assertFalse($matcher->matches(Request::create('/api/hms/configuration')));
        $this->assertNull($dam->getRequest(), 'DeviceAuthenticationManager is not populated on a non-match');
    }

    public function testMatchesRegularRequestReturnsFalseWhenNoCredentialsSource(): void
    {
        $dam = new DeviceAuthenticationManager();
        $dcf = $this->createMock(DeviceCommunicationFactory::class);
        $dcf->method('getRequestedDeviceType')->willReturn($this->deviceType(AuthenticationMethod::BASIC, null));

        $matcher = $this->matcher($dcf, $dam);

        $this->assertFalse($matcher->matches(Request::create('/api/hms/configuration')));
        $this->assertNull($dam->getDeviceType());
    }

    public function testMatchesRegularRequestPopulatesManagerOnMatch(): void
    {
        $deviceType = $this->deviceType(AuthenticationMethod::BASIC, CredentialsSource::USER);

        $dam = new DeviceAuthenticationManager();
        $dcf = $this->createMock(DeviceCommunicationFactory::class);
        $dcf->method('getRequestedDeviceType')->willReturn($deviceType);

        $matcher = $this->matcher($dcf, $dam);
        $request = Request::create('/api/hms/configuration');

        $this->assertTrue($matcher->matches($request));
        $this->assertSame($request, $dam->getRequest());
        $this->assertSame($deviceType, $dam->getDeviceType());
    }

    public static function firmwarePathProvider(): array
    {
        return [
            'parseReturnsNull' => ['parse' => false, 'slugResolves' => false, 'communicationResolves' => false, 'firmwareSecured' => false, 'expected' => false],
            'deviceTypeBySlugNull' => ['parse' => true, 'slugResolves' => false, 'communicationResolves' => false, 'firmwareSecured' => false, 'expected' => false],
            'communicationNull' => ['parse' => true, 'slugResolves' => true, 'communicationResolves' => false, 'firmwareSecured' => false, 'expected' => false],
            'securedFirmwareBasic' => ['parse' => true, 'slugResolves' => true, 'communicationResolves' => true, 'firmwareSecured' => true, 'expected' => true],
            'unsecuredFirmware' => ['parse' => true, 'slugResolves' => true, 'communicationResolves' => true, 'firmwareSecured' => false, 'expected' => false],
        ];
    }

    #[DataProvider('firmwarePathProvider')]
    public function testMatchesFirmwareCheckPath(bool $parse, bool $slugResolves, bool $communicationResolves, bool $firmwareSecured, bool $expected): void
    {
        $deviceType = $this->deviceType(AuthenticationMethod::BASIC, CredentialsSource::USER);

        $dcf = $this->createMock(DeviceCommunicationFactory::class);
        $dcf->method('parseDownloadFirmwareUri')->willReturn(
            $parse ? new DownloadFirmwareUrlModel('hash', 'secret', 'sg-gateway', 'uuid', 'firmware.zip') : null
        );
        $dcf->method('getDeviceTypeBySlug')->willReturn($slugResolves ? $deviceType : null);

        $deviceCommunication = $this->createMock(DeviceCommunicationInterface::class);
        $deviceCommunication->method('isFirmwareSecured')->willReturn($firmwareSecured);
        $dcf->method('getDeviceCommunicationByDeviceType')->willReturn($communicationResolves ? $deviceCommunication : null);

        $dam = new DeviceAuthenticationManager();
        $matcher = $this->matcher($dcf, $dam);

        $this->assertSame($expected, $matcher->matches(Request::create('/device/check/auth/firmware')));
        $this->assertSame($expected ? $deviceType : null, $dam->getDeviceType());
    }

    private function deviceType(AuthenticationMethod $method, ?CredentialsSource $source): DeviceType
    {
        $deviceType = new DeviceType();
        $deviceType->setAuthenticationMethod($method);
        $deviceType->setCredentialsSource($source);

        return $deviceType;
    }

    private function matcher(DeviceCommunicationFactory $dcf, DeviceAuthenticationManager $dam): HttpBasicDeviceRequestMatcher
    {
        $matcher = new HttpBasicDeviceRequestMatcher();
        $matcher->setDeviceCommunicationFactory($dcf);
        $matcher->setDeviceAuthenticationManager($dam);

        return $matcher;
    }
}
