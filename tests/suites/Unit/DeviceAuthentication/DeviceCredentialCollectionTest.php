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

use App\Model\DeviceCredential;
use App\Model\DeviceCredentialCollection;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Testing App\Model\DeviceCredentialCollection (an ordered \IteratorIterator of DeviceCredential).
 * Order matters — DeviceCredentialsPassportFactory tries entries
 * in order and stops at the first that verifies.
 */
#[Group('full')]
#[Group('smoke')]
#[Group('Unit')] // To be used in CI parallel tests
class DeviceCredentialCollectionTest extends TestCase
{
    public function testEmptyCollectionYieldsNothing(): void
    {
        $collection = new DeviceCredentialCollection();

        $this->assertSame([], iterator_to_array($collection));
    }

    public function testConstructorPreservesVarargOrder(): void
    {
        $first = new DeviceCredential('name', 'main');
        $second = new DeviceCredential('name', 'fallback');
        $third = new DeviceCredential('other', 'x');

        $collection = new DeviceCredentialCollection($first, $second, $third);

        $this->assertSame([$first, $second, $third], iterator_to_array($collection));
    }

    public function testAddAppendsAfterConstructorItems(): void
    {
        $ctorItem = new DeviceCredential('name', 'main');
        $addedItem = new DeviceCredential('name', 'fallback');

        $collection = new DeviceCredentialCollection($ctorItem);
        $collection->add($addedItem);

        $this->assertSame([$ctorItem, $addedItem], iterator_to_array($collection));
    }

    public function testCurrentReturnsDeviceCredential(): void
    {
        $item = new DeviceCredential('name', 'main');
        $collection = new DeviceCredentialCollection($item);

        $collection->rewind();

        $this->assertInstanceOf(DeviceCredential::class, $collection->current());
        $this->assertSame($item, $collection->current());
    }

    public function testForeachYieldsInsertionOrderAndIsRewindable(): void
    {
        $first = new DeviceCredential('name', 'main');
        $second = new DeviceCredential('name', 'fallback');

        $collection = new DeviceCredentialCollection();
        $collection->add($first);
        $collection->add($second);

        $firstPass = [];
        foreach ($collection as $entry) {
            $firstPass[] = $entry;
        }

        $secondPass = [];
        foreach ($collection as $entry) {
            $secondPass[] = $entry;
        }

        $this->assertSame([$first, $second], $firstPass);
        $this->assertSame([$first, $second], $secondPass, 'Collection must be re-iterable');
    }
}
