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

namespace Tests\DataFixtures\WebApi\Endpoint;

use App\DataFixtures\AbstractFixtureGroupAsClass;
use App\DataFixtures as ProdFixtures;
use App\Entity\Device;
use App\Entity\DeviceType;
use App\Entity\DeviceTypeSecret;
use App\Enum\SecretValueBehaviour;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Tests\DataFixtures\TestFixtureTrait;

class DeviceSecretFixtures extends AbstractFixtureGroupAsClass implements DependentFixtureInterface
{
    use TestFixtureTrait;

    public function load(ObjectManager $manager): void
    {
        $this->provideObjectManager($manager);

        // Edge gateway has hasDeviceCommands = true, needed for editAction to populate fallbackSecretValue
        $deviceTypeEdgeGateway = $this->getRepository(DeviceType::class)->findOneBy(['name' => 'Edge gateway']);
        $this->provide($deviceTypeEdgeGateway);

        $this->create(Device::class, [
            'name' => 'DeviceSecret test device',
        ]);

        $deviceTypeSecret = new DeviceTypeSecret();
        $deviceTypeSecret->setDeviceType($deviceTypeEdgeGateway);
        $deviceTypeSecret->setName('DeviceSecret test secret');
        $deviceTypeSecret->setDescription('DeviceSecret test secret description');
        $deviceTypeSecret->setUseAsVariable(true);
        $deviceTypeSecret->setVariableNamePrefix('testSecret');
        $deviceTypeSecret->setSecretValueBehaviour(SecretValueBehaviour::RENEW);
        $deviceTypeSecret->setManualForceRenewal(true);
        $deviceTypeSecret->setManualEdit(true);
        $manager->persist($deviceTypeSecret);

        // TK800 does not have hasDeviceCommands - editAction will NOT populate fallbackSecretValue,
        // used to demonstrate that showFallbackSecretValueDeny still blocks access in that case
        $deviceTypeTk800 = $this->getRepository(DeviceType::class)->findOneBy(['name' => 'TK800']);
        $this->provide($deviceTypeTk800);

        $this->create(Device::class, [
            'name' => 'DeviceSecret test device (TK800)',
        ]);

        $deviceTypeSecretTk800 = new DeviceTypeSecret();
        $deviceTypeSecretTk800->setDeviceType($deviceTypeTk800);
        $deviceTypeSecretTk800->setName('DeviceSecret test secret (TK800)');
        $deviceTypeSecretTk800->setDescription('DeviceSecret test secret description (TK800)');
        $deviceTypeSecretTk800->setUseAsVariable(true);
        $deviceTypeSecretTk800->setVariableNamePrefix('testSecret');
        $deviceTypeSecretTk800->setSecretValueBehaviour(SecretValueBehaviour::RENEW);
        $deviceTypeSecretTk800->setManualForceRenewal(true);
        $deviceTypeSecretTk800->setManualEdit(true);
        $manager->persist($deviceTypeSecretTk800);

        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [
            ProdFixtures\DeviceTypeFixtures::class,
        ];
    }
}
