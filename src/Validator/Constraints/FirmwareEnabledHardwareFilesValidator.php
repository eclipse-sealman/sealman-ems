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
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

class FirmwareEnabledHardwareFilesValidator extends ConstraintValidator
{
    public function validate($protocol, Constraint $constraint): void
    {
        if (!$constraint instanceof FirmwareEnabledHardwareFiles) {
            throw new UnexpectedTypeException($constraint, FirmwareEnabledHardwareFiles::class);
        }

        $deviceType = $protocol->getDeviceType();
        if (!$deviceType) {
            return;
        }

        if (!$deviceType->getHasHardwares()) {
            $this->context->buildViolation($constraint->messageDeviceTypeInvalid)->atPath('deviceType')->addViolation();
        }
    }
}
