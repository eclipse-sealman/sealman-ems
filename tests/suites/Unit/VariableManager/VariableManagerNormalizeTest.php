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

namespace Tests\Suites\Unit\VariableManager;

use App\Enum\VariableType;
use App\Service\VariableManager;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Testing App\Service\VariableManager::getNormalizedVariableValue() for VariableType::JSON_OBJECT.
 *
 * Regression coverage for a bug where json_decode($value, true) (associative arrays) collapses
 * empty JSON objects ("{}") and empty JSON arrays ("[]") into the same PHP `[]`, so re-encoding
 * with json_encode() always produced "[]", even for input that was originally an empty object
 * (e.g. "{"o":{}}" was normalized to "{"o":[]}").
 */
#[Group('full')]
#[Group('smoke')]
#[Group('Unit')] // To be used in CI parallel tests
class VariableManagerNormalizeTest extends KernelTestCase
{
    public static function jsonObjectProvider(): array
    {
        return [
            'emptyObject' => ['variableValue' => '{}', 'expectedValue' => '{}'],
            'emptyArray' => ['variableValue' => '[]', 'expectedValue' => '[]'],
            // Exact case reported: an empty object nested in another object must stay an object.
            'nestedEmptyObject' => ['variableValue' => '{"o":{}}', 'expectedValue' => '{"o":{}}'],
            'nestedEmptyArray' => ['variableValue' => '{"o":[]}', 'expectedValue' => '{"o":[]}'],
            'deeplyNestedEmptyObject' => ['variableValue' => '{"a":{"b":{}}}', 'expectedValue' => '{"a":{"b":{}}}'],
            // Associative arrays (JSON objects with scalar values).
            'assocArraySingleKey' => ['variableValue' => '{"c":1}', 'expectedValue' => '{"c":1}'],
            'assocArrayMultipleKeys' => ['variableValue' => '{"c":1,"d":2}', 'expectedValue' => '{"c":1,"d":2}'],
            'nestedAssocArray' => ['variableValue' => '{"a":{"b":1,"c":2}}', 'expectedValue' => '{"a":{"b":1,"c":2}}'],
            'assocArrayWithNestedListAndEmptyObject' => [
                'variableValue' => '{"list":[1,2,3],"obj":{}}',
                'expectedValue' => '{"list":[1,2,3],"obj":{}}',
            ],
            'listOfAssocArrays' => ['variableValue' => '[{"a":1},{"b":2}]', 'expectedValue' => '[{"a":1},{"b":2}]'],
            'nullValueInObject' => ['variableValue' => '{"key":null}', 'expectedValue' => '{"key":null}'],
            'booleanValuesInObject' => ['variableValue' => '{"t":true,"f":false}', 'expectedValue' => '{"t":true,"f":false}'],
            // Whitespace and key order should still be normalized/preserved as before.
            'whitespaceIsNormalized' => ['variableValue' => ' {"key1": "value1" } ', 'expectedValue' => '{"key1":"value1"}'],
            // Invalid JSON must still normalize to null (unaffected by the fix).
            'invalidJsonReturnsNull' => ['variableValue' => '{"key": "value"', 'expectedValue' => null],
        ];
    }

    #[DataProvider('jsonObjectProvider')]
    public function testGetNormalizedVariableValueForJsonObject(string $variableValue, ?string $expectedValue): void
    {
        $variableManager = new VariableManager();

        $normalizedValue = $variableManager->getNormalizedVariableValue(VariableType::JSON_OBJECT, $variableValue);

        $this->assertSame($expectedValue, $normalizedValue);
    }
}
