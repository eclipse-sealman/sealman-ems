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

class VariableNameValidator extends ConstraintValidator
{
    public function validate($value, Constraint $constraint): void
    {
        if (!$constraint instanceof VariableName) {
            throw new UnexpectedTypeException($constraint, VariableName::class);
        }

        if (!preg_match('/^[a-zA-Z_\x7f-\xff][a-zA-Z0-9_\x7f-\xff]*$/', $value)) {
            $this->context->buildViolation($constraint->messageVariableNameInvalid)->addViolation();
        }

        if ('this' == $value) {
            $this->context->buildViolation($constraint->messageVariableNameThisNotAllowed)->addViolation();
        }

        if (str_starts_with($value, 'data_')) {
            $this->context->buildViolation($constraint->messageVariableNameDataNotAllowed)->addViolation();
        }
    }
}
