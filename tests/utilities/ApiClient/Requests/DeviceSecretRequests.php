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

namespace Tests\Utilities\ApiClient\Requests;

use App\Entity\DeviceSecret;
use Tests\Utilities\ApiClient\ApiClientAssert as Assert;
use Tests\Utilities\ApiClient\ApiClientRequest;

trait DeviceSecretRequests
{
    public function getDeviceSecretRequests(): array
    {
        return [
            $this->getDeviceSecretInfo(),
            $this->getDeviceSecretGenerateDeviceTypeSecret(),
            $this->getDeviceSecretShowVariables(),
            $this->getDeviceSecretCreate(),
            $this->getDeviceSecretGenerateDeviceSecret(),
            $this->getDeviceSecretShow(),
            $this->getDeviceSecretShowFallback(),
            $this->getDeviceSecretList(),
            $this->getDeviceSecretEnableForceRenewal(),
            $this->getDeviceSecretDisableForceRenewal(),
            $this->getDeviceSecretEdit(),
            $this->getDeviceSecretClear(),
        ];
    }

    public function getDeviceSecretInfo()
    {
        return new ApiClientRequest(
            uri: '/web/api/devicesecret/{deviceId}/{deviceTypeSecretId}/info',
            uriParameters: [
                'deviceId' => '{device.id}',
                'deviceTypeSecretId' => '{deviceTypeSecret.id}',
            ],
            method: 'GET',
            asserts: [
                Assert::RESPONSE_200,
                Assert::RESPONSE_JSON,
                // Not created yet - a phantom, unpersisted DeviceSecret always starts unrenewed
                'forceRenewal' => false,
                'device.id' => Assert::RESPONSE_VALUE_IS_ID,
                'deviceTypeSecret.id' => Assert::RESPONSE_VALUE_IS_ID,
            ],
        );
    }

    public function getDeviceSecretGenerateDeviceTypeSecret()
    {
        return new ApiClientRequest(
            uri: '/web/api/devicesecret/{deviceId}/{deviceTypeSecretId}/generate/device/type/secret',
            uriParameters: [
                'deviceId' => '{device.id}',
                'deviceTypeSecretId' => '{deviceTypeSecret.id}',
            ],
            method: 'GET',
            asserts: [
                Assert::RESPONSE_200,
                Assert::RESPONSE_JSON,
            ],
        );
    }

    public function getDeviceSecretShowVariables()
    {
        return new ApiClientRequest(
            uri: '/web/api/devicesecret/{deviceSecretId}/show/variables/{deviceId}',
            uriParameters: [
                'deviceSecretId' => '{deviceTypeSecret.id}',
                'deviceId' => '{device.id}',
            ],
            method: 'GET',
            asserts: [
                Assert::RESPONSE_200,
                Assert::RESPONSE_JSON,
                // showVariablesAction hardcodes an 'example' placeholder secret value
                'secretValue' => 'example',
                'encodedVariables' => Assert::RESPONSE_VALUE_IS_ARRAY,
            ],
        );
    }

    public function getDeviceSecretCreate()
    {
        return new ApiClientRequest(
            uri: '/web/api/devicesecret/{deviceId}/{deviceTypeSecretId}/create',
            uriParameters: [
                'deviceId' => '{device.id}',
                'deviceTypeSecretId' => '{deviceTypeSecret.id}',
            ],
            method: 'POST',
            entityClass: DeviceSecret::class,
            provide: true,
            parameters: [
                'secretValue' => 'Secret1!Value',
            ],
            asserts: [
                Assert::RESPONSE_200,
                Assert::RESPONSE_JSON,
                Assert::ENTITY_EXISTS,
                'id' => Assert::RESPONSE_VALUE_IS_ID,
                // Freshly created secrets always start unrenewed
                'forceRenewal' => false,
                'device.id' => Assert::RESPONSE_VALUE_EQUALS_ENTITY_VALUE,
                'deviceTypeSecret.id' => Assert::RESPONSE_VALUE_EQUALS_ENTITY_VALUE,
                'representation' => Assert::RESPONSE_VALUE_EQUALS_ENTITY_VALUE,
            ],
        );
    }

    public function getDeviceSecretGenerateDeviceSecret()
    {
        return new ApiClientRequest(
            uri: '/web/api/devicesecret/{id}/generate/device/secret',
            uriParameters: [
                'id' => '{id}',
            ],
            method: 'GET',
            entityClass: DeviceSecret::class,
            asserts: [
                Assert::RESPONSE_200,
                Assert::RESPONSE_JSON,
            ],
        );
    }

    public function getDeviceSecretShow()
    {
        return new ApiClientRequest(
            uri: '/web/api/devicesecret/{id}/show',
            uriParameters: [
                'id' => '{id}',
            ],
            method: 'GET',
            entityClass: DeviceSecret::class,
            asserts: [
                Assert::RESPONSE_200,
                Assert::RESPONSE_JSON,
                'id' => Assert::RESPONSE_VALUE_IS_ID,
                'encodedVariables' => Assert::RESPONSE_VALUE_IS_ARRAY,
                'representation' => Assert::RESPONSE_VALUE_EQUALS_ENTITY_VALUE,
            ],
        );
    }

    public function getDeviceSecretShowFallback()
    {
        return new ApiClientRequest(
            uri: '/web/api/devicesecret/{id}/fallback/show',
            uriParameters: [
                'id' => '{id}',
            ],
            method: 'GET',
            entityClass: DeviceSecret::class,
            asserts: [
                Assert::RESPONSE_200,
                Assert::RESPONSE_JSON,
                'id' => Assert::RESPONSE_VALUE_IS_ID,
                'encodedVariables' => Assert::RESPONSE_VALUE_IS_ARRAY,
                'representation' => Assert::RESPONSE_VALUE_EQUALS_ENTITY_VALUE,
            ],
        );
    }

    public function getDeviceSecretList()
    {
        return new ApiClientRequest(
            uri: '/web/api/devicesecret/{id}/list',
            uriParameters: [
                'id' => '{device.id}',
            ],
            method: 'POST',
            parameters: [
                'page' => 1,
                'rowsPerPage' => 10,
            ],
            asserts: [
                Assert::RESPONSE_200,
                Assert::RESPONSE_JSON,
                'results' => Assert::RESPONSE_VALUE_IS_ARRAY,
                'rowCount' => Assert::RESPONSE_VALUE_IS_INTEGER,
            ],
        );
    }

    public function getDeviceSecretEnableForceRenewal()
    {
        return new ApiClientRequest(
            uri: '/web/api/devicesecret/{id}/enable/force/renewal',
            uriParameters: [
                'id' => '{id}',
            ],
            method: 'GET',
            entityClass: DeviceSecret::class,
            asserts: [
                Assert::RESPONSE_200,
                Assert::RESPONSE_JSON,
                'id' => Assert::RESPONSE_VALUE_IS_ID,
                'forceRenewal' => true,
            ],
        );
    }

    public function getDeviceSecretDisableForceRenewal()
    {
        return new ApiClientRequest(
            uri: '/web/api/devicesecret/{id}/disable/force/renewal',
            uriParameters: [
                'id' => '{id}',
            ],
            method: 'GET',
            entityClass: DeviceSecret::class,
            asserts: [
                Assert::RESPONSE_200,
                Assert::RESPONSE_JSON,
                'id' => Assert::RESPONSE_VALUE_IS_ID,
                'forceRenewal' => false,
            ],
        );
    }

    public function getDeviceSecretEdit()
    {
        return new ApiClientRequest(
            uri: '/web/api/devicesecret/{id}',
            uriParameters: [
                'id' => '{id}',
            ],
            method: 'POST',
            entityClass: DeviceSecret::class,
            provide: true,
            parameters: [
                'secretValue' => 'Secret2!Value',
            ],
            asserts: [
                Assert::RESPONSE_200,
                Assert::RESPONSE_JSON,
                Assert::ENTITY_EXISTS,
                'id' => Assert::RESPONSE_VALUE_IS_ID,
                'device.id' => Assert::RESPONSE_VALUE_EQUALS_ENTITY_VALUE,
                'deviceTypeSecret.id' => Assert::RESPONSE_VALUE_EQUALS_ENTITY_VALUE,
                'representation' => Assert::RESPONSE_VALUE_EQUALS_ENTITY_VALUE,
            ],
        );
    }

    public function getDeviceSecretClear()
    {
        return new ApiClientRequest(
            uri: '/web/api/devicesecret/{id}',
            uriParameters: [
                'id' => '{id}',
            ],
            method: 'DELETE',
            entityClass: DeviceSecret::class,
            asserts: [
                Assert::RESPONSE_204,
                Assert::ENTITY_NOT_EXISTS,
            ],
        );
    }
}
