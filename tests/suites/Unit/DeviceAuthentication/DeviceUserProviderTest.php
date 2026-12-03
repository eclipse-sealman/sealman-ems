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

use App\Entity\User;
use App\Security\UserProvider\DeviceUserProvider;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;

/**
 * Testing App\Security\UserProvider\DeviceUserProvider.
 *
 * The whole class is a thin repository wrapper, so the EntityManager
 * is mocked here (a deliberate, localized deviation from the "never mock EM" convention) to
 * control findOneBy() return values.
 */
#[Group('full')]
#[Group('smoke')]
#[Group('Unit')] // To be used in CI parallel tests
class DeviceUserProviderTest extends TestCase
{
    private EntityRepository&MockObject $userRepository;
    private DeviceUserProvider $provider;

    protected function setUp(): void
    {
        $this->userRepository = $this->createMock(EntityRepository::class);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getRepository')->with(User::class)->willReturn($this->userRepository);

        $this->provider = new DeviceUserProvider();
        $this->provider->setEntityManager($entityManager);
    }

    public function testLoadDeviceSecretUserReturnsTheFixedCredentialUser(): void
    {
        $user = new User();
        $user->setUsername('deviceSecretCredential');

        $this->userRepository
            ->expects($this->once())
            ->method('findOneBy')
            ->with(['username' => 'deviceSecretCredential', 'roleDeviceSecretCredential' => true])
            ->willReturn($user);

        $this->assertSame($user, $this->provider->loadDeviceSecretUser());
    }

    public function testLoadDeviceSecretUserThrowsWhenMissing(): void
    {
        $this->userRepository
            ->method('findOneBy')
            ->with(['username' => 'deviceSecretCredential', 'roleDeviceSecretCredential' => true])
            ->willReturn(null);

        $this->expectException(UserNotFoundException::class);

        $this->provider->loadDeviceSecretUser();
    }

    public function testLoadUserByIdentifierQueriesByUsernameAndRoleDevice(): void
    {
        $user = new User();
        $user->setUsername('router');

        $this->userRepository
            ->expects($this->once())
            ->method('findOneBy')
            ->with(['username' => 'router', 'roleDevice' => true])
            ->willReturn($user);

        $this->assertSame($user, $this->provider->loadUserByIdentifier('router'));
    }

    public function testLoadUserByIdentifierThrowsWhenMissing(): void
    {
        $this->userRepository->method('findOneBy')->willReturn(null);

        $this->expectException(UserNotFoundException::class);

        $this->provider->loadUserByIdentifier('router');
    }

    public function testLoadUserByUsernameDelegatesToLoadUserByIdentifier(): void
    {
        $user = new User();
        $user->setUsername('router');

        $this->userRepository
            ->expects($this->once())
            ->method('findOneBy')
            ->with(['username' => 'router', 'roleDevice' => true])
            ->willReturn($user);

        $this->assertSame($user, $this->provider->loadUserByUsername('router'));
    }

    /**
     * @return array<string, array{loader: string, username: string, roleFlag: string}>
     */
    public static function certificateCredentialLoaderProvider(): array
    {
        return [
            'x509' => ['loader' => 'loadDeviceX509User', 'username' => 'deviceX509Credential', 'roleFlag' => 'roleDeviceX509Credential'],
            'mTls' => ['loader' => 'loadDeviceMTlsUser', 'username' => 'deviceMTlsCredential', 'roleFlag' => 'roleDeviceMTlsCredential'],
            'mTlsScep' => ['loader' => 'loadDeviceMTlsScepUser', 'username' => 'deviceMTlsScepCredential', 'roleFlag' => 'roleDeviceMTlsScepCredential'],
        ];
    }

    #[DataProvider('certificateCredentialLoaderProvider')]
    public function testCertificateCredentialLoaderReturnsTheFixedAccount(string $loader, string $username, string $roleFlag): void
    {
        $user = new User();
        $user->setUsername($username);

        $this->userRepository
            ->expects($this->once())
            ->method('findOneBy')
            ->with(['username' => $username, $roleFlag => true])
            ->willReturn($user);

        $this->assertSame($user, $this->provider->{$loader}());
    }

    #[DataProvider('certificateCredentialLoaderProvider')]
    public function testCertificateCredentialLoaderThrowsWhenMissing(string $loader, string $username, string $roleFlag): void
    {
        $this->userRepository
            ->method('findOneBy')
            ->with(['username' => $username, $roleFlag => true])
            ->willReturn(null);

        $this->expectException(UserNotFoundException::class);

        $this->provider->{$loader}();
    }

    public function testSupportsClass(): void
    {
        $this->assertTrue($this->provider->supportsClass(User::class));
        $this->assertFalse($this->provider->supportsClass(\stdClass::class));
    }

    public function testRefreshUserIsNoop(): void
    {
        $user = new User();

        $this->assertSame($user, $this->provider->refreshUser($user));
    }
}
