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

class ImportFileRowReinstallConfig2Validator extends ConstraintValidator
{
    public function validate($protocol, Constraint $constraint): void
    {
        if (!$constraint instanceof ImportFileRowReinstallConfig2) {
            throw new UnexpectedTypeException($constraint, ImportFileRowReinstallConfig2::class);
        }

        $deviceType = $protocol->getDeviceType();
        if (!$deviceType) {
            return;
        }

        if ($protocol->getReinstallConfig2() && !$deviceType->getHasConfig2()) {
            $this->context->buildViolation($constraint->messageConfig2Disabled)->atPath('reinstallConfig2')->addViolation();
        }

        if ($protocol->getReinstallConfig2() && $deviceType->getHasAlwaysReinstallConfig2()) {
            $this->context->buildViolation($constraint->messageConfig2Always)->atPath('reinstallConfig2')->addViolation();
        }
    }
}
