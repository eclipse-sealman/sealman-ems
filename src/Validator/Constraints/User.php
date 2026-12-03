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

namespace App\Validator\Constraints;

use Symfony\Component\Validator\Constraint;

#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::IS_REPEATABLE)]
class User extends Constraint
{
    public string $messageCannotDisableYourself = 'validation.user.cannotDisableYourself';
    public string $messageCannotDemoteYourself = 'validation.user.cannotDemoteYourself';
    public string $messageCannotForcePasswordChangeOnYourself = 'validation.user.cannotForcePasswordChangeOnYourself';
    public string $messageOneRoleRequired = 'validation.user.oneRoleRequired';
    public string $messageOneAccessTagRequired = 'validation.user.oneAccessTagRequired';
    public string $messageDisabledExpireAtNotNull = 'validation.user.disabledExpireAtNotNull';
    public string $messageRoleVpnEndpointDevicesRequiresRoleVpn = 'validation.user.roleVpnEndpointDevicesRequiresRoleVpn';

    public function getTargets(): string|array
    {
        return self::CLASS_CONSTRAINT;
    }
}
