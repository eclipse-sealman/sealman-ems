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
use App\Entity\Device;
use App\Entity\DeviceSecret;
use App\Entity\DeviceType;
use App\Entity\DeviceTypeSecret;
use App\Entity\User;
use App\Enum\CredentialsSource;
use App\Model\ResolvedDeviceCredentials;
use App\Service\CertificateManager;
use App\Service\DeviceAuthenticationManager;
use App\Service\DeviceCredentialResolver;
use App\Service\DeviceSecretManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

/**
 * Testing App\Service\DeviceCredentialResolver::resolve().
 *
 * resolve() turns the resolved DeviceType's CredentialsSource into a ResolvedDeviceCredentials:
 * an ordered secret-credential collection (candidates kept on a strict `null !==` check, so an empty
 * string counts) plus, optionally, the already-loaded device User. Doctrine and the secret/decrypt
 * collaborators are mocked so every branch of the match() is reachable.
 */
#[Group('full')]
#[Group('smoke')]
#[Group('Unit')] // To be used in CI parallel tests
class DeviceCredentialResolverTest extends TestCase
{
    private const SECRET_NAME = 'sName';

    public static function resolveBranchProvider(): array
    {
        return [
            'requestNull' => [
                'config' => ['cs' => CredentialsSource::USER, 'requestNull' => true, 'damUser' => 'bob', 'userFound' => true],
                'expectedPasswords' => [], 'expectDeviceUser' => false,
            ],
            'credentialsSourceNull' => [
                'config' => ['cs' => null],
                'expectedPasswords' => [], 'expectDeviceUser' => false,
            ],
            'user_userFound' => [
                'config' => ['cs' => CredentialsSource::USER, 'damUser' => 'bob', 'userFound' => true],
                'expectedPasswords' => [], 'expectDeviceUser' => true,
            ],
            'user_userNotFound' => [
                'config' => ['cs' => CredentialsSource::USER, 'damUser' => 'bob', 'userFound' => false],
                'expectedPasswords' => [], 'expectDeviceUser' => false,
            ],
            'user_noIdentifier' => [
                'config' => ['cs' => CredentialsSource::USER, 'damUser' => null],
                'expectedPasswords' => [], 'expectDeviceUser' => false,
            ],
            'user_emptyIdentifier' => [
                'config' => ['cs' => CredentialsSource::USER, 'damUser' => ''],
                'expectedPasswords' => [], 'expectDeviceUser' => false,
            ],
            'secret_secretFound' => [
                'config' => ['cs' => CredentialsSource::SECRET, 'secretFound' => true, 'decMain' => 'main'],
                'expectedPasswords' => ['main'], 'expectDeviceUser' => false,
            ],
            'secret_secretNotFound' => [
                'config' => ['cs' => CredentialsSource::SECRET, 'secretFound' => false],
                'expectedPasswords' => [], 'expectDeviceUser' => false,
            ],
            'both_secretFound_userFound' => [
                'config' => ['cs' => CredentialsSource::BOTH, 'secretFound' => true, 'decMain' => 'main', 'damUser' => 'bob', 'userFound' => true],
                'expectedPasswords' => ['main'], 'expectDeviceUser' => true,
            ],
            'both_secretNotFound_userFound' => [
                'config' => ['cs' => CredentialsSource::BOTH, 'secretFound' => false, 'damUser' => 'bob', 'userFound' => true],
                'expectedPasswords' => [], 'expectDeviceUser' => true,
            ],
            'both_secretFound_userNotFound' => [
                'config' => ['cs' => CredentialsSource::BOTH, 'secretFound' => true, 'decMain' => 'main', 'damUser' => 'bob', 'userFound' => false],
                'expectedPasswords' => ['main'], 'expectDeviceUser' => false,
            ],
            'secret_secretFound_fallbackDecryptedNull_noFallbackCandidate' => [
                'config' => ['cs' => CredentialsSource::SECRET, 'secretFound' => true, 'decMain' => 'main', 'decFallback' => null, 'rawFallback' => null, 'fallbackEnabled' => true],
                'expectedPasswords' => ['main'], 'expectDeviceUser' => false,
            ],
            'secret_secretFound_fallbackValueSet_appendsFallbackCandidate' => [
                'config' => ['cs' => CredentialsSource::SECRET, 'secretFound' => true, 'decMain' => 'main', 'decFallback' => 'fb', 'rawFallback' => 'enc', 'fallbackEnabled' => true],
                'expectedPasswords' => ['main', 'fb'], 'expectDeviceUser' => false,
            ],
            'both_secretFound_fallbackValueSet_userFound' => [
                'config' => ['cs' => CredentialsSource::BOTH, 'secretFound' => true, 'decMain' => 'main', 'decFallback' => 'fb', 'rawFallback' => 'enc', 'fallbackEnabled' => true, 'damUser' => 'bob', 'userFound' => true],
                'expectedPasswords' => ['main', 'fb'], 'expectDeviceUser' => true,
            ],
            'both_secretFound_fallbackValueSet_userNotFound' => [
                'config' => ['cs' => CredentialsSource::BOTH, 'secretFound' => true, 'decMain' => 'main', 'decFallback' => 'fb', 'rawFallback' => 'enc', 'fallbackEnabled' => true, 'damUser' => 'bob', 'userFound' => false],
                'expectedPasswords' => ['main', 'fb'], 'expectDeviceUser' => false,
            ],
            'userIfSecretMissing_noSecret_userFound' => [
                'config' => ['cs' => CredentialsSource::USER_IF_SECRET_MISSING, 'secretFound' => false, 'damUser' => 'bob', 'userFound' => true],
                'expectedPasswords' => [], 'expectDeviceUser' => true,
            ],
            'userIfSecretMissing_noSecret_userNotFound' => [
                'config' => ['cs' => CredentialsSource::USER_IF_SECRET_MISSING, 'secretFound' => false, 'damUser' => 'bob', 'userFound' => false],
                'expectedPasswords' => [], 'expectDeviceUser' => false,
            ],
            'userIfSecretMissing_secretFound_noFallback' => [
                'config' => ['cs' => CredentialsSource::USER_IF_SECRET_MISSING, 'secretFound' => true, 'decMain' => 'main', 'fallbackEnabled' => false, 'damUser' => 'bob', 'userFound' => true],
                'expectedPasswords' => ['main'], 'expectDeviceUser' => false,
            ],
            'userIfSecretMissing_secretFound_fallbackEnabled_rawNull_appendsUser' => [
                'config' => ['cs' => CredentialsSource::USER_IF_SECRET_MISSING, 'secretFound' => true, 'decMain' => 'main', 'decFallback' => null, 'rawFallback' => null, 'fallbackEnabled' => true, 'damUser' => 'bob', 'userFound' => true],
                'expectedPasswords' => ['main'], 'expectDeviceUser' => true,
            ],
            'userIfSecretMissing_secretFound_fallbackValueSet_noUser' => [
                'config' => ['cs' => CredentialsSource::USER_IF_SECRET_MISSING, 'secretFound' => true, 'decMain' => 'main', 'decFallback' => 'fb', 'rawFallback' => 'enc', 'fallbackEnabled' => true, 'damUser' => 'bob', 'userFound' => true],
                'expectedPasswords' => ['main', 'fb'], 'expectDeviceUser' => false,
            ],
        ];
    }

    #[DataProvider('resolveBranchProvider')]
    public function testResolveBranchMatrix(array $config, array $expectedPasswords, bool $expectDeviceUser): void
    {
        [$resolved, $expectedUser] = $this->runResolve($config);

        $this->assertSame($expectedPasswords, $this->passwordsOf($resolved));
        $this->assertSame($expectDeviceUser ? $expectedUser : null, $resolved->getDeviceUser());

        foreach ($resolved->getCredentials() as $candidate) {
            $this->assertSame(self::SECRET_NAME, $candidate->getUsername(), 'Every secret candidate uses the DeviceSecret name as username');
        }
    }

    public static function secretCollectionProvider(): array
    {
        return [
            'bothDecryptedValuesNull_zeroEntries' => ['decMain' => null, 'decFallback' => null, 'expected' => []],
            'mainOnly_oneEntry' => ['decMain' => 'main', 'decFallback' => null, 'expected' => ['main']],
            'fallbackOnly_oneEntry' => ['decMain' => null, 'decFallback' => 'fb', 'expected' => ['fb']],
            'mainThenFallback_twoEntriesInOrder' => ['decMain' => 'main', 'decFallback' => 'fb', 'expected' => ['main', 'fb']],
            'emptyStringIsKeptAsCandidate' => ['decMain' => '', 'decFallback' => 'fb', 'expected' => ['', 'fb']],
        ];
    }

    #[DataProvider('secretCollectionProvider')]
    public function testSecretCandidateOrderingAndNullGuards(?string $decMain, ?string $decFallback, array $expected): void
    {
        [$resolved] = $this->runResolve([
            'cs' => CredentialsSource::SECRET,
            'secretFound' => true,
            'decMain' => $decMain,
            'decFallback' => $decFallback,
        ]);

        $this->assertSame($expected, $this->passwordsOf($resolved));
    }

    public function testGetCredentialsDeviceSecretShortCircuitsWhenRequestedDeviceTypeMissing(): void
    {
        $deviceSecretRepo = $this->createMock(EntityRepository::class);
        $deviceSecretRepo->expects($this->never())->method('findOneBy');

        $resolver = $this->buildResolver(
            dam: $this->damWith(CredentialsSource::SECRET),
            dcf: $this->dcfReturning(requestedDeviceType: null),
            dsm: $this->createMock(DeviceSecretManager::class),
            userRepo: $this->createMock(EntityRepository::class),
            deviceSecretRepo: $deviceSecretRepo,
        );

        $this->assertSame([], $this->passwordsOf($resolver->resolve()));
    }

    public function testGetCredentialsDeviceSecretShortCircuitsWhenDeviceTypeHasNoSecretCredential(): void
    {
        $deviceSecretRepo = $this->createMock(EntityRepository::class);
        $deviceSecretRepo->expects($this->never())->method('findOneBy');

        $resolver = $this->buildResolver(
            dam: $this->damWith(CredentialsSource::SECRET),
            dcf: $this->dcfReturning(requestedDeviceType: new DeviceType()), // no deviceTypeSecretCredential
            dsm: $this->createMock(DeviceSecretManager::class),
            userRepo: $this->createMock(EntityRepository::class),
            deviceSecretRepo: $deviceSecretRepo,
        );

        $this->assertSame([], $this->passwordsOf($resolver->resolve()));
    }

    public function testGetCredentialsDeviceSecretShortCircuitsWhenRequestedDeviceMissing(): void
    {
        $deviceSecretRepo = $this->createMock(EntityRepository::class);
        $deviceSecretRepo->expects($this->never())->method('findOneBy');

        $deviceType = new DeviceType();
        $deviceType->setDeviceTypeSecretCredential($this->secretCredential());

        $resolver = $this->buildResolver(
            dam: $this->damWith(CredentialsSource::SECRET),
            dcf: $this->dcfReturning(requestedDeviceType: $deviceType, requestedDevice: null),
            dsm: $this->createMock(DeviceSecretManager::class),
            userRepo: $this->createMock(EntityRepository::class),
            deviceSecretRepo: $deviceSecretRepo,
        );

        $this->assertSame([], $this->passwordsOf($resolver->resolve()));
    }

    public function testGetCredentialsDeviceSecretQueriesByDeviceTypeSecretAndDevice(): void
    {
        $deviceTypeSecret = $this->secretCredential();
        $device = $this->createMock(Device::class);

        $deviceSecret = new DeviceSecret();
        $deviceSecret->setDeviceTypeSecret($deviceTypeSecret);

        $deviceSecretRepo = $this->createMock(EntityRepository::class);
        $deviceSecretRepo
            ->expects($this->once())
            ->method('findOneBy')
            ->with(['deviceTypeSecret' => $deviceTypeSecret, 'device' => $device])
            ->willReturn($deviceSecret);

        $deviceType = new DeviceType();
        $deviceType->setDeviceTypeSecretCredential($deviceTypeSecret);

        $dsm = $this->createMock(DeviceSecretManager::class);
        $dsm->method('getDecryptedSecretValue')->willReturn('main');
        $dsm->method('getDecryptedFallbackSecretValue')->willReturn(null);

        $resolver = $this->buildResolver(
            dam: $this->damWith(CredentialsSource::SECRET),
            dcf: $this->dcfReturning(requestedDeviceType: $deviceType, requestedDevice: $device),
            dsm: $dsm,
            userRepo: $this->createMock(EntityRepository::class),
            deviceSecretRepo: $deviceSecretRepo,
        );

        $this->assertSame(['main'], $this->passwordsOf($resolver->resolve()));
    }

    /**
     * @return array{0: ResolvedDeviceCredentials, 1: ?User} the resolved result and the User the mocked repo returns
     */
    private function runResolve(array $config): array
    {
        $config += [
            'cs' => null,
            'requestNull' => false,
            'secretFound' => false,
            'decMain' => null,
            'decFallback' => null,
            'rawFallback' => null,
            'fallbackEnabled' => false,
            'damUser' => null,
            'userFound' => false,
        ];

        $dam = new DeviceAuthenticationManager();
        $dam->setRequest($config['requestNull'] ? null : new Request());

        $deviceType = new DeviceType();
        $deviceType->setCredentialsSource($config['cs']);
        $dam->setDeviceType($deviceType);

        if (null !== $config['damUser']) {
            $dam->setUserIdentifier($config['damUser']);
        }

        $foundUser = null;
        if ($config['userFound']) {
            $foundUser = new User();
            $foundUser->setUsername((string) $config['damUser']);
        }
        $userRepo = $this->createMock(EntityRepository::class);
        $userRepo->method('findOneBy')->willReturn($foundUser);

        $deviceSecretRepo = $this->createMock(EntityRepository::class);
        $dsm = $this->createMock(DeviceSecretManager::class);

        if ($config['secretFound']) {
            $deviceTypeSecret = $this->secretCredential();

            $requestedDeviceType = new DeviceType();
            $requestedDeviceType->setDeviceTypeSecretCredential($deviceTypeSecret);

            $deviceSecret = new DeviceSecret();
            $deviceSecret->setDeviceTypeSecret($deviceTypeSecret);
            $deviceSecret->setFallbackEnabled($config['fallbackEnabled']);
            $deviceSecret->setFallbackSecretValue($config['rawFallback']);

            $deviceSecretRepo->method('findOneBy')->willReturn($deviceSecret);
            $dsm->method('getDecryptedSecretValue')->willReturn($config['decMain']);
            $dsm->method('getDecryptedFallbackSecretValue')->willReturn($config['decFallback']);

            $dcf = $this->dcfReturning(
                requestedDeviceType: $requestedDeviceType,
                requestedDevice: $this->createMock(Device::class),
            );
        } else {
            $dcf = $this->dcfReturning(requestedDeviceType: null);
        }

        $resolved = $this->buildResolver($dam, $dcf, $dsm, $userRepo, $deviceSecretRepo)->resolve();

        return [$resolved, $foundUser];
    }

    private function buildResolver(
        DeviceAuthenticationManager $dam,
        DeviceCommunicationFactory $dcf,
        DeviceSecretManager $dsm,
        EntityRepository $userRepo,
        EntityRepository $deviceSecretRepo,
    ): DeviceCredentialResolver {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getRepository')->willReturnMap([
            [User::class, $userRepo],
            [DeviceSecret::class, $deviceSecretRepo],
        ]);

        $resolver = new DeviceCredentialResolver();
        $resolver->setDeviceAuthenticationManager($dam);
        $resolver->setEntityManager($entityManager);
        $resolver->setDeviceCommunicationFactory($dcf);
        $resolver->setDeviceSecretManager($dsm);
        $resolver->setCertificateManager($this->createMock(CertificateManager::class));

        return $resolver;
    }

    private function damWith(CredentialsSource $credentialsSource): DeviceAuthenticationManager
    {
        $dam = new DeviceAuthenticationManager();
        $dam->setRequest(new Request());

        $deviceType = new DeviceType();
        $deviceType->setCredentialsSource($credentialsSource);
        $dam->setDeviceType($deviceType);

        return $dam;
    }

    private function dcfReturning(?DeviceType $requestedDeviceType, ?Device $requestedDevice = null): DeviceCommunicationFactory
    {
        $dcf = $this->createMock(DeviceCommunicationFactory::class);
        $dcf->method('getRequestedDeviceType')->willReturn($requestedDeviceType);
        $dcf->method('getRequestedDevice')->willReturn($requestedDevice);

        return $dcf;
    }

    private function secretCredential(): DeviceTypeSecret
    {
        $deviceTypeSecret = new DeviceTypeSecret();
        $deviceTypeSecret->setName(self::SECRET_NAME);

        return $deviceTypeSecret;
    }

    /** @return list<string> */
    private function passwordsOf(ResolvedDeviceCredentials $resolved): array
    {
        $passwords = [];
        foreach ($resolved->getCredentials() as $candidate) {
            $passwords[] = $candidate->getPassword();
        }

        return $passwords;
    }
}
