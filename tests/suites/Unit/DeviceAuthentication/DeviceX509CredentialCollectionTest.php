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

use App\Model\DeviceMTlsCredential;
use App\Model\DeviceX509Credential;
use App\Model\DeviceX509CredentialCollection;
use App\Model\DeviceX509CredentialInterface;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Testing App\Model\DeviceX509CredentialCollection - an ordered \IteratorIterator of
 * DeviceX509CredentialInterface candidates. Order matters: DeviceX509CredentialsPassportFactory tries
 * entries in order and stops at the first that verifies, and DeviceX509CredentialResolver both seeds
 * the constructor and append()s later, mixing DeviceX509Credential and DeviceMTlsCredential freely.
 */
#[Group('full')]
#[Group('smoke')]
#[Group('Unit')] // To be used in CI parallel tests
class DeviceX509CredentialCollectionTest extends TestCase
{
    public function testEmptyCollectionYieldsNothing(): void
    {
        $this->assertSame([], iterator_to_array(new DeviceX509CredentialCollection()));
    }

    public function testConstructorPreservesVarargOrder(): void
    {
        $first = new DeviceX509Credential('cert-a');
        $second = new DeviceMTlsCredential('ca-b');
        $third = new DeviceX509Credential('cert-c');

        $collection = new DeviceX509CredentialCollection($first, $second, $third);

        $this->assertSame([$first, $second, $third], iterator_to_array($collection));
    }

    public function testAddAppendsAfterConstructorItems(): void
    {
        $constructed = new DeviceX509Credential('cert-a');
        $appended = new DeviceMTlsCredential('ca-b');

        $collection = new DeviceX509CredentialCollection($constructed);
        $collection->add($appended);

        $this->assertSame([$constructed, $appended], iterator_to_array($collection));
    }

    public function testCurrentReturnsTheFirstCredential(): void
    {
        $first = new DeviceX509Credential('cert-a');
        $collection = new DeviceX509CredentialCollection($first, new DeviceMTlsCredential('ca-b'));

        $collection->rewind();

        $this->assertInstanceOf(DeviceX509CredentialInterface::class, $collection->current());
        $this->assertSame($first, $collection->current());
    }

    public function testCollectionIsReiterable(): void
    {
        $first = new DeviceX509Credential('cert-a');
        $second = new DeviceMTlsCredential('ca-b');

        $collection = new DeviceX509CredentialCollection();
        $collection->add($first);
        $collection->add($second);

        $this->assertSame([$first, $second], iterator_to_array($collection, false));
        $this->assertSame([$first, $second], iterator_to_array($collection, false), 'Collection must be re-iterable');
    }
}
