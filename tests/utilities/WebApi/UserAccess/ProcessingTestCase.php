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

namespace Tests\Utilities\WebApi\UserAccess;

class ProcessingTestCase
{
    public function __construct(
        public string $deviceName,
        public AccessibleEndpointDevice|NonAccessibleEndpointDevice|null $element1,
        public AccessibleEndpointDevice|NonAccessibleEndpointDevice|null $element2,
        public AccessibleEndpointDevice|NonAccessibleEndpointDevice|null $element3,
        public AccessibleEndpointDevice|NonAccessibleEndpointDevice|null $element4,
        public AccessibleEndpointDevice|NonAccessibleEndpointDevice|null $element5,
    ) {
    }

    public function getElements(): array
    {
        return [
            1 => $this->element1,
            2 => $this->element2,
            3 => $this->element3,
            4 => $this->element4,
            5 => $this->element5,
        ];
    }

    public static function getElementOriginalName(int $key): string
    {
        return 'Endpoint device #'.$key;
    }

    public static function getElementUpdatedName(int $key): string
    {
        return 'Endpoint device #'.$key.' updated';
    }

    public static function getDataElementName(NonAccessibleEndpointDevice|AccessibleEndpointDevice|null $element): string
    {
        return match (true) {
            null === $element => '(empty)',
            $element instanceof NonAccessibleEndpointDevice => 'Non-accessible [action = '.$element->action->value.']',
            $element instanceof AccessibleEndpointDevice => 'Accessible [action = '.$element->action->value.']',
        };
    }
}
