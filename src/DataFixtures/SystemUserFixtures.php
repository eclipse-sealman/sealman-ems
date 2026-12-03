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

namespace App\DataFixtures;

use App\Entity\User;
use App\Service\Helper\ActorProviderTrait;
use Doctrine\Persistence\ObjectManager;

class SystemUserFixtures extends AbstractFixtureGroupProd
{
    use ActorProviderTrait;

    public function load(ObjectManager $manager): void
    {
        // System user is created first and flushed on its own, so it can be used as actor (createdBy, updatedBy) of everything else
        $system = new User();
        $system->setUsername('system');
        $system->setPassword('system');
        $system->setSalt('system');
        $system->setRoleSystem(true);
        $system->setCreatedBy($system);
        $system->setUpdatedBy($system);
        $manager->persist($system);
        $manager->flush();

        // Actor has to be set only after system user is flushed. Not managed actor is persisted by blameable listener recursively.
        $this->actorProvider->setCustomActor($system);
    }
}
