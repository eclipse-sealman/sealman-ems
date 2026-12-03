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

namespace App\Entity\Traits;

use App\Model\AuditableInterface;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

trait CertificateFallbackDataEntityTrait
{
    #[Groups([AuditableInterface::GROUP])]
    #[ORM\Column(type: Types::BOOLEAN)]
    private bool $fallbackEnabled = false;

    #[Groups([AuditableInterface::ENCRYPTED_GROUP])]
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $fallbackCertificate = null;

    #[Groups([AuditableInterface::ENCRYPTED_GROUP])]
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $fallbackPrivateKey = null;

    #[Groups([AuditableInterface::ENCRYPTED_GROUP])]
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $fallbackCertificateCa = null;

    #[Groups([AuditableInterface::GROUP])]
    #[ORM\Column(type: Types::BOOLEAN)]
    private ?bool $fallbackCertificateGenerated = false;

    public function getFallbackEnabled(): bool
    {
        return $this->fallbackEnabled;
    }

    public function setFallbackEnabled(bool $fallbackEnabled)
    {
        $this->fallbackEnabled = $fallbackEnabled;
    }

    public function getFallbackCertificate(): ?string
    {
        return $this->fallbackCertificate;
    }

    public function setFallbackCertificate(?string $fallbackCertificate)
    {
        $this->fallbackCertificate = $fallbackCertificate;
    }

    public function getFallbackPrivateKey(): ?string
    {
        return $this->fallbackPrivateKey;
    }

    public function setFallbackPrivateKey(?string $fallbackPrivateKey)
    {
        $this->fallbackPrivateKey = $fallbackPrivateKey;
    }

    public function getFallbackCertificateCa(): ?string
    {
        return $this->fallbackCertificateCa;
    }

    public function setFallbackCertificateCa(?string $fallbackCertificateCa)
    {
        $this->fallbackCertificateCa = $fallbackCertificateCa;
    }

    public function getFallbackCertificateGenerated(): ?bool
    {
        return $this->fallbackCertificateGenerated;
    }

    public function setFallbackCertificateGenerated(?bool $fallbackCertificateGenerated)
    {
        $this->fallbackCertificateGenerated = $fallbackCertificateGenerated;
    }
}
