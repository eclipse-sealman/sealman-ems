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

use App\Service\UploadManager;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints\FileValidator as BaseFileValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

class TusFileValidator extends BaseFileValidator
{
    public function validate($value, Constraint $constraint): void
    {
        if (!$constraint instanceof TusFile) {
            throw new UnexpectedTypeException($constraint, TusFile::class);
        }

        if (null === $value || '' === $value) {
            return;
        }

        if (UploadManager::isTusUploadedFile($value)) {
            $tusFile = UploadManager::getTusFile($value);
            if ($tusFile) {
                $filepath = $tusFile['file_path'];
            } else {
                $filepath = $value;
            }
        } else {
            $filepath = $value;
        }

        parent::validate($filepath, $constraint);
    }
}
