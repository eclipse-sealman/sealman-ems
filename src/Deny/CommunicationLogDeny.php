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

namespace App\Deny;

use App\Entity\CommunicationLog;
use App\Security\SecurityHelperTrait;
use Carve\ApiBundle\Deny\AbstractApiObjectDeny;

class CommunicationLogDeny extends AbstractApiObjectDeny
{
    use SecurityHelperTrait;

    public const CUSTOM_DATA_VALUES = 'customDataValues';
    public const SHOW_CONTENT = 'showContent';

    public function customDataValuesDeny(CommunicationLog $object): ?string
    {
        if (!$object->getDeviceType()?->getHasCustomData()) {
            return 'accessDenied';
        }

        if ($object->getCommunicationLogCustomData()->isEmpty()) {
            return 'accessDenied';
        }

        return null;
    }

    public function showContentDeny(CommunicationLog $object): ?string
    {
        if (!$this->hasAccessToLogContent($object)) {
            return 'accessDenied';
        }

        if (!$object->getCommunicationLogContent()?->getContent()) {
            return 'noContent';
        }

        return null;
    }
}
