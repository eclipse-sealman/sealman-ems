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
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Testing App\Model\DeviceCredential.
 *
 * A single username + password candidate for a device authentication attempt.
 */
#[Group('full')]
#[Group('smoke')]
#[Group('Unit')] // To be used in CI parallel tests
class DeviceCredentialModelTest extends TestCase
{
    public static function credentialProvider(): array
    {
        return [
            'plain' => ['username' => 'deviceSecretName', 'password' => 's3cr3t'],
            'emptyPassword' => ['username' => 'deviceSecretName', 'password' => ''],
            'emptyUsername' => ['username' => '', 'password' => 's3cr3t'],
        ];
    }

    #[DataProvider('credentialProvider')]
    public function testGettersReturnConstructorValues(string $username, string $password): void
    {
        $credential = new DeviceCredential($username, $password);

        $this->assertSame($username, $credential->getUsername());
        $this->assertSame($password, $credential->getPassword());
    }
}
