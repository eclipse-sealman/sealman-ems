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

namespace App\Security\UserProvider;

use App\Entity\User;
use App\Service\Helper\EntityManagerTrait;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

/**
 * Provides users with roleDevice - used for device communication.
 */
class DeviceUserProvider implements UserProviderInterface
{
    use EntityManagerTrait;

    public function loadUserByIdentifier(string $identifier): UserInterface
    {
        return $this->loadDeviceUser(['username' => $identifier, 'roleDevice' => true]);
    }

    public function loadDeviceSecretUser(): UserInterface
    {
        return $this->loadDeviceUser(['username' => 'deviceSecretCredential', 'roleDeviceSecretCredential' => true]);
    }

    public function loadDeviceMTlsUser(): UserInterface
    {
        return $this->loadDeviceUser(['username' => 'deviceMTlsCredential', 'roleDeviceMTlsCredential' => true]);
    }

    public function loadDeviceMTlsScepUser(): UserInterface
    {
        return $this->loadDeviceUser(['username' => 'deviceMTlsScepCredential', 'roleDeviceMTlsScepCredential' => true]);
    }

    public function loadDeviceX509User(): UserInterface
    {
        return $this->loadDeviceUser(['username' => 'deviceX509Credential', 'roleDeviceX509Credential' => true]);
    }

    /**
     * Every public loader does the same thing - look up a User by username + role flag and fail with
     * UserNotFoundException when absent - so the lookup lives here once and each loader only names its
     * criteria. Kept private: callers should go through the intention-revealing loadDevice*User() methods.
     *
     * @param array<string, mixed> $criteria
     */
    private function loadDeviceUser(array $criteria): UserInterface
    {
        $user = $this->getRepository(User::class)->findOneBy($criteria);

        if (!$user) {
            throw new UserNotFoundException();
        }

        return $user;
    }

    /**
     * @deprecated since Symfony 5.3, use loadUserByIdentifier() instead
     */
    public function loadUserByUsername(string $username)
    {
        return $this->loadUserByIdentifier($username);
    }

    public function supportsClass($class): bool
    {
        return User::class === $class;
    }

    public function refreshUser(UserInterface $user): UserInterface
    {
        return $user; // noop
    }
}
