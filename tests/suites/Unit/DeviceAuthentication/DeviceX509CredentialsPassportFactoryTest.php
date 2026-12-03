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
use App\Entity\User;
use App\Enum\AuthenticationMethod;
use App\Helper\CertificateValidation;
use App\Model\DeviceMTlsCredential;
use App\Model\DeviceX509Credential;
use App\Model\DeviceX509CredentialCollection;
use App\Model\DeviceX509CredentialInterface;
use App\Security\UserProvider\DeviceUserProvider;
use App\Service\DeviceAuthenticationManager;
use App\Service\DeviceX509CredentialResolver;
use App\Service\DeviceX509CredentialsPassportFactory;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Core\User\InMemoryUser;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;

/**
 * Testing App\Service\DeviceX509CredentialsPassportFactory::createPassport().
 *
 * It walks the DeviceX509CredentialResolver::resolve() candidates in order, verifies each against the
 * presented certificate (isSameCertificates for X509, isCertificateValidAndSignedByCa for mTLS) and,
 * on the first that verifies, returns a SelfValidatingPassport whose badge loader is the fixed
 * per-method credential account. No verifying candidate -> BadCredentialsException.
 *
 * The verification maths lives in CertificateValidation (covered by its own test), so it is mocked
 * here to a boolean and this test focuses on candidate iteration and the method -> user-loader mapping.
 */
#[Group('full')]
#[Group('smoke')]
#[Group('Unit')] // To be used in CI parallel tests
class DeviceX509CredentialsPassportFactoryTest extends TestCase
{
    private const PRESENTED_CERTIFICATE = '-----BEGIN CERTIFICATE-----presented-----END CERTIFICATE-----';

    private CertificateValidation&MockObject $certificateValidation;
    private DeviceUserProvider&MockObject $deviceUserProvider;
    private DeviceAuthenticationManager&MockObject $deviceAuthenticationManager;

    private InMemoryUser $x509User;
    private InMemoryUser $mTlsUser;
    private InMemoryUser $mTlsScepUser;

    protected function setUp(): void
    {
        $this->certificateValidation = $this->createMock(CertificateValidation::class);

        $this->x509User = new InMemoryUser('deviceX509Credential', null);
        $this->mTlsUser = new InMemoryUser('deviceMTlsCredential', null);
        $this->mTlsScepUser = new InMemoryUser('deviceMTlsScepCredential', null);

        $this->deviceUserProvider = $this->createMock(DeviceUserProvider::class);
        $this->deviceUserProvider->method('loadDeviceX509User')->willReturn($this->x509User);
        $this->deviceUserProvider->method('loadDeviceMTlsUser')->willReturn($this->mTlsUser);
        $this->deviceUserProvider->method('loadDeviceMTlsScepUser')->willReturn($this->mTlsScepUser);

        $this->deviceAuthenticationManager = $this->createMock(DeviceAuthenticationManager::class);
        $this->deviceAuthenticationManager->method('getUserIdentifier')->willReturn('device-cn');
    }

    public function testFirstVerifyingCandidateWinsAndIterationStops(): void
    {
        $this->withAuthenticationMethod(AuthenticationMethod::X509);

        $first = new DeviceX509Credential('cert-a');
        $second = new DeviceX509Credential('cert-b');
        $third = new DeviceX509Credential('cert-c');

        // Only the second candidate matches the presented certificate
        $this->certificateValidation
            ->expects($this->exactly(2))
            ->method('isSameCertificates')
            ->willReturnCallback(fn (string $presented, string $stored): bool => self::PRESENTED_CERTIFICATE === $presented && 'cert-b' === $stored);

        $passport = $this->factory($first, $second, $third)->createPassport(self::PRESENTED_CERTIFICATE);

        $this->assertInstanceOf(SelfValidatingPassport::class, $passport);
        $this->assertSame('device-cn', $passport->getBadge(UserBadge::class)->getUserIdentifier());
    }

    public function testX509MethodLoadsTheX509CredentialUser(): void
    {
        $this->withAuthenticationMethod(AuthenticationMethod::X509);
        $this->certificateValidation->method('isSameCertificates')->willReturn(true);

        $passport = $this->factory(new DeviceX509Credential('cert'))->createPassport(self::PRESENTED_CERTIFICATE);

        $loader = $passport->getBadge(UserBadge::class)->getUserLoader();
        $this->assertNotNull($loader);
        $this->assertSame($this->x509User, $loader('device-cn'));
    }

    public function testMTlsMethodVerifiesAgainstCaAndLoadsTheMTlsCredentialUser(): void
    {
        $this->withAuthenticationMethod(AuthenticationMethod::MTLS);

        $credential = new DeviceMTlsCredential('ca-pem', true, 'crl-pem');
        $this->certificateValidation
            ->expects($this->once())
            ->method('isCertificateValidAndSignedByCa')
            ->with(self::PRESENTED_CERTIFICATE, 'ca-pem', true, 'crl-pem')
            ->willReturn(true);

        $passport = $this->factory($credential)->createPassport(self::PRESENTED_CERTIFICATE);

        $loader = $passport->getBadge(UserBadge::class)->getUserLoader();
        $this->assertNotNull($loader);
        $this->assertSame($this->mTlsUser, $loader('device-cn'));
    }

    public function testMTlsScepMethodLoadsTheScepCredentialUser(): void
    {
        $this->withAuthenticationMethod(AuthenticationMethod::MTLS_SCEP);
        $this->certificateValidation->method('isCertificateValidAndSignedByCa')->willReturn(true);

        $passport = $this->factory(new DeviceMTlsCredential('ca-pem', true, 'crl-pem'))->createPassport(self::PRESENTED_CERTIFICATE);

        $loader = $passport->getBadge(UserBadge::class)->getUserLoader();
        $this->assertNotNull($loader);
        $this->assertSame($this->mTlsScepUser, $loader('device-cn'));
    }

    public function testEmptyCandidateListThrowsBadCredentials(): void
    {
        $this->withAuthenticationMethod(AuthenticationMethod::X509);

        $this->expectException(BadCredentialsException::class);
        $this->expectExceptionMessage('Invalid credentials.');

        $this->factory()->createPassport(self::PRESENTED_CERTIFICATE);
    }

    public function testNoVerifyingCandidateThrowsBadCredentials(): void
    {
        $this->withAuthenticationMethod(AuthenticationMethod::X509);
        $this->certificateValidation->method('isSameCertificates')->willReturn(false);

        $this->expectException(BadCredentialsException::class);
        $this->expectExceptionMessage('Invalid credentials.');

        $this->factory(new DeviceX509Credential('cert'))->createPassport(self::PRESENTED_CERTIFICATE);
    }

    public function testNonCertificateAuthenticationMethodThrows(): void
    {
        // A candidate verifies, but the resolved DeviceType is on a non-certificate method: the
        // user-loader match has no arm for it and must reject rather than silently pick a provider.
        $this->withAuthenticationMethod(AuthenticationMethod::BASIC);
        $this->certificateValidation->method('isSameCertificates')->willReturn(true);

        $this->expectException(BadCredentialsException::class);
        $this->expectExceptionMessage('Invalid authentication method.');

        $this->factory(new DeviceX509Credential('cert'))->createPassport(self::PRESENTED_CERTIFICATE);
    }

    public function testUnsupportedCredentialTypeThrows(): void
    {
        $this->withAuthenticationMethod(AuthenticationMethod::X509);

        $unknownCredential = new class implements DeviceX509CredentialInterface {};

        $this->expectException(BadCredentialsException::class);
        $this->expectExceptionMessage('Unsupported credential type.');

        $this->factory($unknownCredential)->createPassport(self::PRESENTED_CERTIFICATE);
    }

    public function testUserBadgeIdentifierComesFromTheManagerNotTheCandidate(): void
    {
        $this->withAuthenticationMethod(AuthenticationMethod::X509);
        $this->certificateValidation->method('isSameCertificates')->willReturn(true);

        $passport = $this->factory(new DeviceX509Credential('unrelated-stored-pem'))->createPassport(self::PRESENTED_CERTIFICATE);

        $this->assertSame('device-cn', $passport->getBadge(UserBadge::class)->getUserIdentifier());
    }

    public function testNullUserIdentifierIsRejected(): void
    {
        $manager = $this->createMock(DeviceAuthenticationManager::class);
        $manager->method('getUserIdentifier')->willReturn(null);
        $deviceType = $this->createMock(DeviceType::class);
        $deviceType->method('getAuthenticationMethod')->willReturn(AuthenticationMethod::X509);
        $manager->method('getDeviceType')->willReturn($deviceType);

        $this->certificateValidation->method('isSameCertificates')->willReturn(true);

        // The authenticator is responsible for setting the identifier (from the cert CN) before the
        // factory runs; without it the UserBadge constructor rejects the empty identifier.
        $this->expectException(\TypeError::class);

        $this->factoryWith($manager, new DeviceX509Credential('cert'))->createPassport(self::PRESENTED_CERTIFICATE);
    }

    public function testNullDeviceTypeInUserLoaderThrows(): void
    {
        // getDeviceType() returns null (never stubbed): a candidate still verifies, but resolveUserLoader()
        // has no arm for a null method and must reject rather than pick a provider.
        $this->certificateValidation->method('isSameCertificates')->willReturn(true);

        $this->expectException(BadCredentialsException::class);
        $this->expectExceptionMessage('Invalid authentication method.');

        $this->factory(new DeviceX509Credential('cert'))->createPassport(self::PRESENTED_CERTIFICATE);
    }

    public function testMTlsScepPassesCrlArgumentsThrough(): void
    {
        $this->withAuthenticationMethod(AuthenticationMethod::MTLS_SCEP);

        $this->certificateValidation
            ->expects($this->once())
            ->method('isCertificateValidAndSignedByCa')
            ->with(self::PRESENTED_CERTIFICATE, 'scep-ca-pem', true, 'scep-crl-pem')
            ->willReturn(true);

        $passport = $this->factory(new DeviceMTlsCredential('scep-ca-pem', true, 'scep-crl-pem'))->createPassport(self::PRESENTED_CERTIFICATE);

        $this->assertSame($this->mTlsScepUser, $passport->getBadge(UserBadge::class)->getUserLoader()('device-cn'));
    }

    public function testMixedCandidateTypesAreIteratedInOrder(): void
    {
        $this->withAuthenticationMethod(AuthenticationMethod::MTLS);

        $this->certificateValidation->expects($this->once())->method('isSameCertificates')->willReturn(false);
        $this->certificateValidation->expects($this->once())->method('isCertificateValidAndSignedByCa')->willReturn(true);

        $passport = $this->factory(
            new DeviceX509Credential('stored-pem'),
            new DeviceMTlsCredential('ca-pem', false, null),
        )->createPassport(self::PRESENTED_CERTIFICATE);

        $this->assertInstanceOf(SelfValidatingPassport::class, $passport);
        $this->assertSame($this->mTlsUser, $passport->getBadge(UserBadge::class)->getUserLoader()('device-cn'));
    }

    private function withAuthenticationMethod(AuthenticationMethod $authenticationMethod): void
    {
        $deviceType = $this->createMock(DeviceType::class);
        $deviceType->method('getAuthenticationMethod')->willReturn($authenticationMethod);
        $this->deviceAuthenticationManager->method('getDeviceType')->willReturn($deviceType);
    }

    private function factory(DeviceX509CredentialInterface ...$candidates): DeviceX509CredentialsPassportFactory
    {
        return $this->factoryWith($this->deviceAuthenticationManager, ...$candidates);
    }

    private function factoryWith(DeviceAuthenticationManager $manager, DeviceX509CredentialInterface ...$candidates): DeviceX509CredentialsPassportFactory
    {
        $resolver = $this->createMock(DeviceX509CredentialResolver::class);
        $resolver->method('resolve')->willReturn(new DeviceX509CredentialCollection(...$candidates));

        $factory = new DeviceX509CredentialsPassportFactory($resolver, $this->certificateValidation, $this->deviceUserProvider);
        $factory->setDeviceAuthenticationManager($manager);

        return $factory;
    }
}
