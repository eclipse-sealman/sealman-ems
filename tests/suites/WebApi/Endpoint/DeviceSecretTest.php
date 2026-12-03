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

namespace Tests\Suites\WebApi\Endpoint;

use App\DataFixtures as ProdFixtures;
use App\Entity\Device;
use App\Entity\DeviceTypeSecret;
use PHPUnit\Framework\Attributes\Group;
use Tests\DataFixtures as TestFixtures;
use Tests\Utilities\Abstract\AbstractTestCase;
use Tests\Utilities\ApiClient\ApiClientAssert as Assert;

#[Group('full')]
#[Group('smoke')]
#[Group('WebApi')] // To be used in CI parallel tests
class DeviceSecretTest extends AbstractTestCase
{
    public static function getFixtureGroups(): array
    {
        return [
            ProdFixtures\ConfigurationFixtures::class,
            ProdFixtures\UserFixtures::class,
            ProdFixtures\DeviceTypeFixtures::class,
            TestFixtures\User\DisableAdminForcePasswordChangeFixtures::class,
            TestFixtures\WebApi\Endpoint\DeviceSecretFixtures::class,
        ];
    }

    public function testDeviceSecretsWithDeviceCommands()
    {
        $this->loginApi('admin', 'admin');

        $device = $this->getRepository(Device::class)->findOneBy(['name' => 'DeviceSecret test device']);
        $this->getApiClient()->provide(Device::class, ['id' => $device->getId()]);

        $deviceTypeSecret = $this->getRepository(DeviceTypeSecret::class)->findOneBy(['name' => 'DeviceSecret test secret']);
        $this->getApiClient()->provide(DeviceTypeSecret::class, ['id' => $deviceTypeSecret->getId()]);

        // Not created yet - info/generate/showVariables use a phantom, unpersisted DeviceSecret
        $this->getApiClient()->request(
            uri: '/web/api/devicesecret/{deviceId}/{deviceTypeSecretId}/info',
        );
        $this->getApiClient()->request(
            uri: '/web/api/devicesecret/{deviceId}/{deviceTypeSecretId}/generate/device/type/secret',
        );
        $this->getApiClient()->request(
            uri: '/web/api/devicesecret/{deviceSecretId}/show/variables/{deviceId}',
        );

        $this->getApiClient()->request(
            uri: '/web/api/devicesecret/{deviceId}/{deviceTypeSecretId}/create',
        );
        $this->getApiClient()->request(
            uri: '/web/api/devicesecret/{id}/generate/device/secret',
        );
        $this->getApiClient()->request(
            uri: '/web/api/devicesecret/{id}/show',
            asserts: [
                // Proves the encrypt/decrypt round-trip returns exactly what was submitted on create
                'secretValue' => 'Secret1!Value',
            ],
        );

        // Fallback secret value is only populated by editAction and only when the DeviceType has hasDeviceCommands
        $this->getApiClient()->request(
            uri: '/web/api/devicesecret/{id}/fallback/show',
            asserts: fn () => [Assert::RESPONSE_403],
        );

        $this->getApiClient()->request(
            uri: '/web/api/devicesecret/{id}/list',
            asserts: [
                'rowCount' => 1,
                'results.0.id' => Assert::RESPONSE_VALUE_IS_ID,
                // Confirms the deny map reflects real entity state for an existing secret
                'results.0.deny.create' => 'deny.deviceSecret.deviceSecretExists',
                'results.0.deny.showFallbackSecretValue' => 'deny.deviceSecret.fallbackSecretValueDoesNotExist',
            ],
        );

        $this->getApiClient()->request(
            uri: '/web/api/devicesecret/{id}/enable/force/renewal',
        );
        $this->getApiClient()->request(
            uri: '/web/api/devicesecret/{id}/enable/force/renewal',
            asserts: fn () => [Assert::RESPONSE_403],
        );
        $this->getApiClient()->request(
            uri: '/web/api/devicesecret/{id}/disable/force/renewal',
        );
        $this->getApiClient()->request(
            uri: '/web/api/devicesecret/{id}/disable/force/renewal',
            asserts: fn () => [Assert::RESPONSE_403],
        );

        $this->getApiClient()->request(
            uri: '/web/api/devicesecret/{id}',
            method: 'POST',
            asserts: [
                // disableForceRenewal above left forceRenewal false; edit does not touch it
                'forceRenewal' => false,
            ],
        );

        // Confirms the edit above actually persisted and re-encrypted the new secret value
        $this->getApiClient()->request(
            uri: '/web/api/devicesecret/{id}/show',
            asserts: [
                'secretValue' => 'Secret2!Value',
            ],
        );

        // Edge gateway has hasDeviceCommands = true, so edit above populated fallbackSecretValue
        $this->getApiClient()->request(
            uri: '/web/api/devicesecret/{id}/fallback/show',
            asserts: [
                // Fallback holds the value that was active before the edit
                'secretValue' => 'Secret1!Value',
            ],
        );

        $this->getApiClient()->request(
            uri: '/web/api/devicesecret/{id}',
            method: 'DELETE',
        );
    }

    // TK800 does not have hasDeviceCommands - proves showFallbackSecretValueDeny still blocks
    // access after an edit, when the DeviceType does not support populating a fallback value
    public function testDeviceSecretsWithoutDeviceCommands()
    {
        $this->loginApi('admin', 'admin');

        $device = $this->getRepository(Device::class)->findOneBy(['name' => 'DeviceSecret test device (TK800)']);
        $this->getApiClient()->provide(Device::class, ['id' => $device->getId()]);

        $deviceTypeSecret = $this->getRepository(DeviceTypeSecret::class)->findOneBy(['name' => 'DeviceSecret test secret (TK800)']);
        $this->getApiClient()->provide(DeviceTypeSecret::class, ['id' => $deviceTypeSecret->getId()]);

        // Not created yet - info/generate/showVariables use a phantom, unpersisted DeviceSecret
        $this->getApiClient()->request(
            uri: '/web/api/devicesecret/{deviceId}/{deviceTypeSecretId}/info',
        );
        $this->getApiClient()->request(
            uri: '/web/api/devicesecret/{deviceId}/{deviceTypeSecretId}/generate/device/type/secret',
        );
        $this->getApiClient()->request(
            uri: '/web/api/devicesecret/{deviceSecretId}/show/variables/{deviceId}',
        );

        $this->getApiClient()->request(
            uri: '/web/api/devicesecret/{deviceId}/{deviceTypeSecretId}/create',
        );
        $this->getApiClient()->request(
            uri: '/web/api/devicesecret/{id}/generate/device/secret',
        );
        $this->getApiClient()->request(
            uri: '/web/api/devicesecret/{id}/show',
            asserts: [
                // Proves the encrypt/decrypt round-trip returns exactly what was submitted on create
                'secretValue' => 'Secret1!Value',
            ],
        );

        // Fallback secret value is only populated by editAction and only when the DeviceType has hasDeviceCommands
        $this->getApiClient()->request(
            uri: '/web/api/devicesecret/{id}/fallback/show',
            asserts: fn () => [Assert::RESPONSE_403],
        );

        $this->getApiClient()->request(
            uri: '/web/api/devicesecret/{id}/list',
            asserts: [
                'rowCount' => 1,
                'results.0.id' => Assert::RESPONSE_VALUE_IS_ID,
                // Confirms the deny map reflects real entity state for an existing secret
                'results.0.deny.create' => 'deny.deviceSecret.deviceSecretExists',
                'results.0.deny.showFallbackSecretValue' => 'deny.deviceSecret.fallbackSecretValueDoesNotExist',
            ],
        );

        $this->getApiClient()->request(
            uri: '/web/api/devicesecret/{id}/enable/force/renewal',
        );
        $this->getApiClient()->request(
            uri: '/web/api/devicesecret/{id}/enable/force/renewal',
            asserts: fn () => [Assert::RESPONSE_403],
        );
        $this->getApiClient()->request(
            uri: '/web/api/devicesecret/{id}/disable/force/renewal',
        );
        $this->getApiClient()->request(
            uri: '/web/api/devicesecret/{id}/disable/force/renewal',
            asserts: fn () => [Assert::RESPONSE_403],
        );

        $this->getApiClient()->request(
            uri: '/web/api/devicesecret/{id}',
            method: 'POST',
            asserts: [
                // disableForceRenewal above left forceRenewal false; edit does not touch it
                'forceRenewal' => false,
            ],
        );

        // Confirms the edit above actually persisted and re-encrypted the new secret value
        $this->getApiClient()->request(
            uri: '/web/api/devicesecret/{id}/show',
            asserts: [
                'secretValue' => 'Secret2!Value',
            ],
        );

        // Edge gateway has hasDeviceCommands = true, so edit above populated fallbackSecretValue
        $this->getApiClient()->request(
            uri: '/web/api/devicesecret/{id}/fallback/show',
            asserts: fn () => [Assert::RESPONSE_403],
        );

        $this->getApiClient()->request(
            uri: '/web/api/devicesecret/{id}',
            method: 'DELETE',
        );
    }
}
