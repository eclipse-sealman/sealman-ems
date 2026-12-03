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
use App\Model\DeviceCredential;
use App\Model\DeviceCredentialCollection;
use App\Model\ResolvedDeviceCredentials;
use App\Security\UserProvider\DeviceUserProvider;
use App\Service\DeviceCredentialResolver;
use App\Service\DeviceCredentialsPassportFactory;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Core\User\InMemoryUser;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Credentials\PasswordCredentials;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;

/**
 * Testing App\Service\DeviceCredentialsPassportFactory::createPassport().
 *
 * It walks the DeviceCredentialResolver::resolve() candidates: the first whose password verifies wins
 * (SelfValidatingPassport via DeviceUserProvider::loadDeviceSecretUser); otherwise, if a device User was
 * resolved, a plain user Passport whose badge already carries that User; otherwise BadCredentialsException.
 */
#[Group('full')]
#[Group('smoke')]
#[Group('Unit')] // To be used in CI parallel tests
class DeviceCredentialsPassportFactoryTest extends TestCase
{
    private InMemoryUser $deviceSecretUser;

    protected function setUp(): void
    {
        $this->deviceSecretUser = new InMemoryUser('deviceSecretCredential', null);
    }

    public function testFirstMatchingCandidateProducesSelfValidatingPassport(): void
    {
        $resolved = new ResolvedDeviceCredentials(credentials: $this->collection(['u1' => 'p1', 'u2' => 'p2']));
        $calls = [];
        $verifier = function (string $username, string $password) use (&$calls): bool {
            $calls[] = [$username, $password];

            return 'u1' === $username && 'p1' === $password;
        };

        $passport = $this->factory($resolved)->createPassport($verifier, new PasswordCredentials('p1'));

        $this->assertInstanceOf(SelfValidatingPassport::class, $passport);
        $this->assertSame('u1', $passport->getBadge(UserBadge::class)->getUserIdentifier());
        $this->assertSame([['u1', 'p1']], $calls, 'Iteration stops at the first verifying candidate');

        // The badge's user loader is DeviceUserProvider::loadDeviceSecretUser() — it ignores the
        // badge identifier and always returns the fixed deviceSecretCredential user.
        $loader = $passport->getBadge(UserBadge::class)->getUserLoader();
        $this->assertSame($this->deviceSecretUser, $loader('u1'));
    }

    public function testSecondCandidateMatchesAfterFirstFails(): void
    {
        $resolved = new ResolvedDeviceCredentials(credentials: $this->collection(['u1' => 'p1', 'u2' => 'p2']));
        $calls = [];
        $verifier = function (string $username, string $password) use (&$calls): bool {
            $calls[] = [$username, $password];

            return 'u2' === $username && 'p2' === $password;
        };

        $passport = $this->factory($resolved)->createPassport($verifier, new PasswordCredentials('p2'));

        $this->assertInstanceOf(SelfValidatingPassport::class, $passport);
        $this->assertSame('u2', $passport->getBadge(UserBadge::class)->getUserIdentifier());
        $this->assertSame([['u1', 'p1'], ['u2', 'p2']], $calls, 'Candidates are tried in order');
    }

    public function testFallsBackToResolvedDeviceUser(): void
    {
        $deviceUser = new User();
        $deviceUser->setUsername('bob');

        $resolved = new ResolvedDeviceCredentials(
            credentials: $this->collection(['u1' => 'p1']),
            deviceUser: $deviceUser,
        );
        $credentials = new PasswordCredentials('irrelevant');

        $passport = $this->factory($resolved)->createPassport(fn () => false, $credentials);

        $this->assertNotInstanceOf(SelfValidatingPassport::class, $passport);
        $this->assertSame('bob', $passport->getBadge(UserBadge::class)->getUserIdentifier());
        $this->assertTrue($passport->hasBadge(PasswordCredentials::class), 'The passed credentials badge is attached');

        // The badge carries the already-loaded User so the firewall provider does not query again.
        $loader = $passport->getBadge(UserBadge::class)->getUserLoader();
        $this->assertSame($deviceUser, $loader('bob'));
    }

    public function testEmptyResolutionThrowsBadCredentials(): void
    {
        $this->expectException(BadCredentialsException::class);
        $this->expectExceptionMessage('Invalid credentials');

        $this->factory(new ResolvedDeviceCredentials())->createPassport(fn () => false, new PasswordCredentials('x'));
    }

    public function testNoVerifyingCandidateAndNoDeviceUserThrowsBadCredentials(): void
    {
        $resolved = new ResolvedDeviceCredentials(credentials: $this->collection(['u1' => 'p1']));

        $this->expectException(BadCredentialsException::class);
        $this->expectExceptionMessage('Invalid credentials');

        $this->factory($resolved)->createPassport(fn () => false, new PasswordCredentials('x'));
    }

    private function factory(ResolvedDeviceCredentials $resolved): DeviceCredentialsPassportFactory
    {
        $resolver = $this->createMock(DeviceCredentialResolver::class);
        $resolver->method('resolve')->willReturn($resolved);

        $deviceUserProvider = $this->createMock(DeviceUserProvider::class);
        $deviceUserProvider->method('loadDeviceSecretUser')->willReturn($this->deviceSecretUser);

        return new DeviceCredentialsPassportFactory($resolver, $deviceUserProvider);
    }

    /**
     * @param array<string, string> $candidates username => password, in order
     */
    private function collection(array $candidates): DeviceCredentialCollection
    {
        $collection = new DeviceCredentialCollection();
        foreach ($candidates as $username => $password) {
            $collection->add(new DeviceCredential($username, $password));
        }

        return $collection;
    }
}
