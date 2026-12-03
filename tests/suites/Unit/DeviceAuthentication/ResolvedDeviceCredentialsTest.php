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
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Testing App\Model\ResolvedDeviceCredentials.
 *
 * The resolved candidate set for a request: an ordered DeviceCredentialCollection plus an optional
 * already-loaded device User. DeviceCredentialsPassportFactory consumes it.
 */
#[Group('full')]
#[Group('smoke')]
#[Group('Unit')] // To be used in CI parallel tests
class ResolvedDeviceCredentialsTest extends TestCase
{
    public function testDefaultConstructorGivesEmptyCollectionAndNoDeviceUser(): void
    {
        $resolved = new ResolvedDeviceCredentials();

        $this->assertInstanceOf(DeviceCredentialCollection::class, $resolved->getCredentials());
        $this->assertSame([], iterator_to_array($resolved->getCredentials()));
        $this->assertNull($resolved->getDeviceUser());
    }

    public function testKeepsProvidedCollectionInstance(): void
    {
        $collection = new DeviceCredentialCollection(new DeviceCredential('name', 'main'));

        $resolved = new ResolvedDeviceCredentials(credentials: $collection);

        $this->assertSame($collection, $resolved->getCredentials());
        $this->assertNull($resolved->getDeviceUser());
    }

    public function testKeepsProvidedDeviceUser(): void
    {
        $user = new User();
        $user->setUsername('deviceUser');

        $resolved = new ResolvedDeviceCredentials(deviceUser: $user);

        $this->assertSame($user, $resolved->getDeviceUser());
        $this->assertSame([], iterator_to_array($resolved->getCredentials()), 'Collection still defaults to empty');
    }

    public function testCarriesBothCollectionAndDeviceUser(): void
    {
        $collection = new DeviceCredentialCollection(new DeviceCredential('name', 'main'));
        $user = new User();
        $user->setUsername('deviceUser');

        $resolved = new ResolvedDeviceCredentials(credentials: $collection, deviceUser: $user);

        $this->assertSame($collection, $resolved->getCredentials());
        $this->assertSame($user, $resolved->getDeviceUser());
    }

    public function testNullCredentialsStillProduceNonNullEmptyCollection(): void
    {
        $resolved = new ResolvedDeviceCredentials(credentials: null, deviceUser: null);

        $this->assertInstanceOf(DeviceCredentialCollection::class, $resolved->getCredentials());
        $this->assertSame([], iterator_to_array($resolved->getCredentials()));
    }
}
