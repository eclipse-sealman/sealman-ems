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
use App\Entity\Certificate;
use App\Entity\CertificateType;
use App\Entity\Device;
use App\Entity\DeviceMTlsAuthentication;
use App\Entity\DeviceType;
use App\Enum\AuthenticationMethod;
use App\Enum\CrlType;
use App\Model\DeviceMTlsCredential;
use App\Model\DeviceX509Credential;
use App\Service\CertificateManager;
use App\Service\DeviceAuthenticationManager;
use App\Service\DeviceX509CredentialResolver;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * Testing App\Service\DeviceX509CredentialResolver::resolve().
 *
 * resolve() turns the request-matcher-resolved DeviceType's AuthenticationMethod into an ordered
 * DeviceX509CredentialCollection: the device's own stored certificate for X509, one DeviceMTlsCredential
 * per DeviceMTlsAuthentication row for MTLS, and the SCEP CA (+CRL) for MTLS_SCEP. Doctrine, the
 * certificate manager, the device-communication factory and the HTTP client are mocked so every match
 * arm, every fail-closed catch and every null short-circuit is reachable. The certificate maths and
 * the passport wiring live elsewhere (CertificateValidationTest / DeviceX509CredentialsPassportFactoryTest).
 */
#[Group('full')]
#[Group('smoke')]
#[Group('Unit')] // To be used in CI parallel tests
class DeviceX509CredentialResolverTest extends TestCase
{
    private CertificateManager&\PHPUnit\Framework\MockObject\MockObject $certificateManager;
    private DeviceCommunicationFactory&\PHPUnit\Framework\MockObject\MockObject $deviceCommunicationFactory;
    private HttpClientInterface&\PHPUnit\Framework\MockObject\MockObject $httpClient;
    private EntityRepository&\PHPUnit\Framework\MockObject\MockObject $mTlsAuthenticationRepository;
    private EntityRepository&\PHPUnit\Framework\MockObject\MockObject $certificateRepository;

    protected function setUp(): void
    {
        $this->certificateManager = $this->createMock(CertificateManager::class);
        $this->deviceCommunicationFactory = $this->createMock(DeviceCommunicationFactory::class);
        $this->httpClient = $this->createMock(HttpClientInterface::class);
        $this->mTlsAuthenticationRepository = $this->createMock(EntityRepository::class);
        $this->certificateRepository = $this->createMock(EntityRepository::class);
    }

    public function testReturnsEmptyCollectionWhenRequestIsMissing(): void
    {
        $deviceType = $this->deviceType(AuthenticationMethod::X509);

        $resolver = $this->resolver($this->manager(null, $deviceType));

        $this->assertSame([], iterator_to_array($resolver->resolve()));
    }

    public function testReturnsEmptyCollectionWhenDeviceTypeIsMissing(): void
    {
        $resolver = $this->resolver($this->manager(new Request(), null));

        $this->assertSame([], iterator_to_array($resolver->resolve()));
    }

    public function testReturnsEmptyCollectionWhenAuthenticationMethodIsMissing(): void
    {
        $resolver = $this->resolver($this->manager(new Request(), $this->deviceType(null)));

        $this->assertSame([], iterator_to_array($resolver->resolve()));
    }

    /**
     * @return array<string, array{method: AuthenticationMethod}>
     */
    public static function nonCertificateMethodProvider(): array
    {
        return [
            'none' => ['method' => AuthenticationMethod::NONE],
            'basic' => ['method' => AuthenticationMethod::BASIC],
            'digest' => ['method' => AuthenticationMethod::DIGEST],
        ];
    }

    #[DataProvider('nonCertificateMethodProvider')]
    public function testNonCertificateMethodIsGuardedAgainst(AuthenticationMethod $method): void
    {
        $resolver = $this->resolver($this->manager(new Request(), $this->deviceType($method)));

        $this->expectException(BadCredentialsException::class);
        $this->expectExceptionMessage('Invalid authentication method.');

        $resolver->resolve();
    }

    // --- X509 ------------------------------------------------------------------------------------

    public function testX509WithoutCredentialCertificateTypeYieldsNoCandidate(): void
    {
        $deviceType = $this->deviceType(AuthenticationMethod::X509);

        $resolver = $this->resolver($this->manager(new Request(), $deviceType));

        $this->assertSame([], iterator_to_array($resolver->resolve()));
    }

    public function testX509WithNoRequestedDeviceYieldsNoCandidate(): void
    {
        $deviceType = $this->deviceType(AuthenticationMethod::X509);
        $deviceType->setDeviceTypeCertificateTypeCredential(new CertificateType());
        $this->deviceCommunicationFactory->method('getRequestedDevice')->willReturn(null);

        $resolver = $this->resolver($this->manager(new Request(), $deviceType));

        $this->assertSame([], iterator_to_array($resolver->resolve()));
    }

    public function testX509WithNoStoredCertificateRowYieldsNoCandidate(): void
    {
        $certificateType = new CertificateType();
        $device = $this->createMock(Device::class);

        $deviceType = $this->deviceType(AuthenticationMethod::X509);
        $deviceType->setDeviceTypeCertificateTypeCredential($certificateType);
        $this->deviceCommunicationFactory->method('getRequestedDevice')->willReturn($device);
        $this->certificateRepository
            ->expects($this->exactly(2))
            ->method('findOneBy')
            ->with(['certificateType' => $certificateType, 'device' => $device])
            ->willReturn(null);

        $resolver = $this->resolver($this->manager(new Request(), $deviceType));

        $this->assertSame([], iterator_to_array($resolver->resolve()));
    }

    public function testX509WithBlankCertificateContentYieldsNoCandidate(): void
    {
        $deviceType = $this->deviceType(AuthenticationMethod::X509);
        $deviceType->setDeviceTypeCertificateTypeCredential(new CertificateType());
        $this->deviceCommunicationFactory->method('getRequestedDevice')->willReturn($this->createMock(Device::class));
        $this->certificateRepository->method('findOneBy')->willReturn(new Certificate());
        $this->certificateManager->method('getCertificate')->willReturn(null);

        $resolver = $this->resolver($this->manager(new Request(), $deviceType));

        $this->assertSame([], iterator_to_array($resolver->resolve()));
    }

    public function testX509HappyPathYieldsTheStoredDeviceCertificate(): void
    {
        $certificate = new Certificate();
        $deviceType = $this->deviceType(AuthenticationMethod::X509);
        $deviceType->setDeviceTypeCertificateTypeCredential(new CertificateType());
        $this->deviceCommunicationFactory->method('getRequestedDevice')->willReturn($this->createMock(Device::class));
        $this->certificateRepository->method('findOneBy')->willReturn($certificate);
        $this->certificateManager
            ->expects($this->once())
            ->method('getCertificate')
            ->with($certificate)
            ->willReturn('device-pem');

        $candidates = iterator_to_array($this->resolver($this->manager(new Request(), $deviceType))->resolve());

        $this->assertCount(1, $candidates);
        $this->assertInstanceOf(DeviceX509Credential::class, $candidates[0]);
        $this->assertSame('device-pem', $candidates[0]->getCertificateContent());
    }

    // --- MTLS_SCEP ------------------------------------------------------------------------------

    public function testMTlsScepWithoutScepCertificateTypeYieldsNoCandidate(): void
    {
        $resolver = $this->resolver($this->manager(new Request(), $this->deviceType(AuthenticationMethod::MTLS_SCEP)));

        $this->assertSame([], iterator_to_array($resolver->resolve()));
    }

    public function testMTlsScepWithNullCaContentYieldsNoCandidate(): void
    {
        $deviceType = $this->deviceType(AuthenticationMethod::MTLS_SCEP);
        $deviceType->setDeviceTypeCertificateTypeMTlsScepAuthentication(new CertificateType());
        $this->certificateManager->method('getCaCertificateForCertificateType')->willReturn(null);

        $resolver = $this->resolver($this->manager(new Request(), $deviceType));

        $this->assertSame([], iterator_to_array($resolver->resolve()));
    }

    /**
     * @return array<string, array{failing: 'ca'|'crl'}>
     */
    public static function scepRetrievalFailureProvider(): array
    {
        return [
            'caRetrievalThrows' => ['failing' => 'ca'],
            'crlRetrievalThrows' => ['failing' => 'crl'],
        ];
    }

    #[DataProvider('scepRetrievalFailureProvider')]
    public function testMTlsScepFailsClosedWhenRetrievalThrows(string $failing): void
    {
        $deviceType = $this->deviceType(AuthenticationMethod::MTLS_SCEP);
        $deviceType->setDeviceTypeCertificateTypeMTlsScepAuthentication(new CertificateType());

        if ('ca' === $failing) {
            $this->certificateManager->method('getCaCertificateForCertificateType')->willThrowException(new \RuntimeException('boom'));
        } else {
            $this->certificateManager->method('getCaCertificateForCertificateType')->willReturn('ca-pem');
            $this->certificateManager->method('getCrlContentForCertificateType')->willThrowException(new \RuntimeException('boom'));
        }

        $resolver = $this->resolver($this->manager(new Request(), $deviceType));

        $this->assertSame([], iterator_to_array($resolver->resolve()));
    }

    /**
     * @return array<string, array{crl: ?string}>
     */
    public static function scepHappyPathProvider(): array
    {
        return [
            'withCrl' => ['crl' => 'crl-pem'],
            'withoutCrl' => ['crl' => null],
        ];
    }

    #[DataProvider('scepHappyPathProvider')]
    public function testMTlsScepHappyPathYieldsOneCrlEnabledCandidate(?string $crl): void
    {
        $deviceType = $this->deviceType(AuthenticationMethod::MTLS_SCEP);
        $deviceType->setDeviceTypeCertificateTypeMTlsScepAuthentication(new CertificateType());
        $this->certificateManager->method('getCaCertificateForCertificateType')->willReturn('ca-pem');
        $this->certificateManager->method('getCrlContentForCertificateType')->willReturn($crl);

        $candidates = iterator_to_array($this->resolver($this->manager(new Request(), $deviceType))->resolve());

        $this->assertCount(1, $candidates);
        $this->assertInstanceOf(DeviceMTlsCredential::class, $candidates[0]);
        $this->assertSame('ca-pem', $candidates[0]->getCaCertificateContent());
        $this->assertTrue($candidates[0]->getValidateCrl());
        $this->assertSame($crl, $candidates[0]->getCrlContent());
    }

    // --- MTLS -----------------------------------------------------------------------------------

    public function testMTlsRowWithoutCaCertificateIsSkipped(): void
    {
        $this->stubMTlsAuthenticationRows([$this->mTlsRow(null, CrlType::NONE)]);

        $resolver = $this->resolver($this->manager(new Request(), $this->deviceType(AuthenticationMethod::MTLS)));

        $this->assertSame([], iterator_to_array($resolver->resolve()));
    }

    public function testMTlsCrlTypeNoneYieldsCandidateWithoutCrlValidation(): void
    {
        $this->stubMTlsAuthenticationRows([$this->mTlsRow('ca-pem', CrlType::NONE)]);

        $candidates = iterator_to_array($this->resolver($this->manager(new Request(), $this->deviceType(AuthenticationMethod::MTLS)))->resolve());

        $this->assertCount(1, $candidates);
        $this->assertInstanceOf(DeviceMTlsCredential::class, $candidates[0]);
        $this->assertSame('ca-pem', $candidates[0]->getCaCertificateContent());
        $this->assertFalse($candidates[0]->getValidateCrl());
        $this->assertNull($candidates[0]->getCrlContent());
    }

    public function testMTlsCrlTypePemUsesTheInlineCrl(): void
    {
        $this->stubMTlsAuthenticationRows([$this->mTlsRow('ca-pem', CrlType::PEM, crl: 'inline-crl')]);

        $candidates = iterator_to_array($this->resolver($this->manager(new Request(), $this->deviceType(AuthenticationMethod::MTLS)))->resolve());

        $this->assertCount(1, $candidates);
        $this->assertInstanceOf(DeviceMTlsCredential::class, $candidates[0]);
        $this->assertTrue($candidates[0]->getValidateCrl());
        $this->assertSame('inline-crl', $candidates[0]->getCrlContent());
    }

    /**
     * @return array<string, array{outcome: 'ok'|'non200'|'throws'|'nullUrl', expectedCrl: ?string}>
     */
    public static function crlUrlProvider(): array
    {
        return [
            'status200ReturnsBody' => ['outcome' => 'ok', 'expectedCrl' => 'downloaded-crl'],
            'non200ReturnsNull' => ['outcome' => 'non200', 'expectedCrl' => null],
            'transportErrorReturnsNull' => ['outcome' => 'throws', 'expectedCrl' => null],
            'nullUrlReturnsNull' => ['outcome' => 'nullUrl', 'expectedCrl' => null],
        ];
    }

    #[DataProvider('crlUrlProvider')]
    public function testMTlsCrlTypeUrlFetchesTheCrlAndFailsClosed(string $outcome, ?string $expectedCrl): void
    {
        $url = 'nullUrl' === $outcome ? null : 'https://crl.example.test/ca.crl';

        if ('throws' === $outcome) {
            $this->httpClient->method('request')->willThrowException(new \RuntimeException('offline'));
        } elseif (null !== $url) {
            $response = $this->createMock(ResponseInterface::class);
            $response->method('getStatusCode')->willReturn('non200' === $outcome ? 404 : 200);
            $response->method('getContent')->willReturn('downloaded-crl');
            $this->httpClient->method('request')->with('GET', $url, ['max_duration' => 7, 'timeout' => 7, 'verify_peer' => true, 'verify_host' => true])->willReturn($response);
        }

        $this->stubMTlsAuthenticationRows([$this->mTlsRow('ca-pem', CrlType::URL, crlUrl: $url, crlUrlTimeout: 7, crlUrlVerifyServerSslCertificate: true)]);

        $candidates = iterator_to_array($this->resolver($this->manager(new Request(), $this->deviceType(AuthenticationMethod::MTLS)))->resolve());

        $this->assertCount(1, $candidates);
        $this->assertInstanceOf(DeviceMTlsCredential::class, $candidates[0]);
        $this->assertTrue($candidates[0]->getValidateCrl());
        $this->assertSame($expectedCrl, $candidates[0]->getCrlContent());
    }

    public function testMTlsNullCrlTypeIsGuardedAgainst(): void
    {
        $this->stubMTlsAuthenticationRows([$this->mTlsRow('ca-pem', null)]);

        $resolver = $this->resolver($this->manager(new Request(), $this->deviceType(AuthenticationMethod::MTLS)));

        $this->expectException(BadCredentialsException::class);
        $this->expectExceptionMessage('Invalid CRL type.');

        $resolver->resolve();
    }

    public function testMTlsMultipleRowsProduceOrderedCandidates(): void
    {
        $this->stubMTlsAuthenticationRows([
            $this->mTlsRow('ca-a', CrlType::PEM, crl: 'crl-a'),
            $this->mTlsRow('ca-b', CrlType::NONE),
        ]);

        $candidates = iterator_to_array($this->resolver($this->manager(new Request(), $this->deviceType(AuthenticationMethod::MTLS)))->resolve());

        $this->assertCount(2, $candidates);
        $this->assertInstanceOf(DeviceMTlsCredential::class, $candidates[0]);
        $this->assertInstanceOf(DeviceMTlsCredential::class, $candidates[1]);
        $this->assertSame('ca-a', $candidates[0]->getCaCertificateContent());
        $this->assertSame('crl-a', $candidates[0]->getCrlContent());
        $this->assertSame('ca-b', $candidates[1]->getCaCertificateContent());
        $this->assertFalse($candidates[1]->getValidateCrl());
    }

    // --- helpers -------------------------------------------------------------------------------

    private function deviceType(?AuthenticationMethod $method): DeviceType
    {
        $deviceType = new DeviceType();
        $deviceType->setAuthenticationMethod($method);

        return $deviceType;
    }

    private function manager(?Request $request, ?DeviceType $deviceType): DeviceAuthenticationManager
    {
        $manager = new DeviceAuthenticationManager();
        $manager->setRequest($request);
        $manager->setDeviceType($deviceType);

        return $manager;
    }

    private function resolver(DeviceAuthenticationManager $manager): DeviceX509CredentialResolver
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getRepository')->willReturnMap([
            [DeviceMTlsAuthentication::class, $this->mTlsAuthenticationRepository],
            [Certificate::class, $this->certificateRepository],
        ]);

        $resolver = new DeviceX509CredentialResolver();
        $resolver->setDeviceAuthenticationManager($manager);
        $resolver->setCertificateManager($this->certificateManager);
        $resolver->setDeviceCommunicationFactory($this->deviceCommunicationFactory);
        $resolver->setEntityManager($entityManager);
        $resolver->setHttpClient($this->httpClient);

        return $resolver;
    }

    /**
     * @param list<DeviceMTlsAuthentication> $rows
     */
    private function stubMTlsAuthenticationRows(array $rows): void
    {
        $query = $this->createMock(Query::class);
        $query->method('getResult')->willReturn($rows);

        $queryBuilder = $this->createMock(QueryBuilder::class);
        $queryBuilder->method('andWhere')->willReturnSelf();
        $queryBuilder->method('setParameter')->willReturnSelf();
        $queryBuilder->method('getQuery')->willReturn($query);

        $this->mTlsAuthenticationRepository->method('createQueryBuilder')->with('da')->willReturn($queryBuilder);
    }

    private function mTlsRow(?string $ca, ?CrlType $crlType, ?string $crl = null, ?string $crlUrl = null, ?int $crlUrlTimeout = null, ?bool $crlUrlVerifyServerSslCertificate = true): DeviceMTlsAuthentication
    {
        $row = new DeviceMTlsAuthentication();
        $row->setCertificateCa($ca);
        $row->setCrlType($crlType);
        $row->setCertificateCrl($crl);
        $row->setCertificateCrlUrl($crlUrl);
        $row->setCertificateCrlUrlTimeout($crlUrlTimeout);
        $row->setCertificateCrlUrlVerifyServerSslCertificate($crlUrlVerifyServerSslCertificate);

        return $row;
    }
}
