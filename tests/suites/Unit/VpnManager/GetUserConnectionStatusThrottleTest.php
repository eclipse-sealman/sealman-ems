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

namespace Tests\Suites\Unit\VpnManager;

use App\Entity\Certificate;
use App\Entity\Device;
use App\Entity\DeviceType;
use App\Enum\CertificateEntity;
use App\Model\VpnConnectedClientsModel;
use App\Provider\Model\VpnConnectedClientsCollection;
use App\Service\PkiProviderFactory;
use App\Service\VpnProviderFactory;
use PHPUnit\Framework\Attributes\Group;
use Tests\DataFixtures as TestFixtures;
use Tests\Utilities\Abstract\AbstractTestCase;
use Tests\Utilities\Mock\PkiProvider\DevicesMockPkiProvider;
use Tests\Utilities\Mock\PkiProvider\TechniciansMockPkiProvider;
use Tests\Utilities\Mock\VpnProvider\MockVpnProvider;

#[Group('full')]
#[Group('smoke')]
/**
 * Test whether getUserConnectionStatus will throttle an update by checking device vpnConnected field.
 */
class GetUserConnectionStatusThrottleTest extends AbstractTestCase
{
    public static function getFixtureGroups(): array
    {
        return [
            'prod',
            TestFixtures\Configuration\ScepFixtures::class,
            TestFixtures\Configuration\VpnFixtures::class,
            TestFixtures\Configuration\DisablePasswordRequirementsFixtures::class,
            TestFixtures\User\DisableAdminForcePasswordChangeFixtures::class,
        ];
    }

    /**
     * Any changes to database will be rolled back after each test case.
     * This also applies when using a provider as each dataset is a separate test case.
     */
    public static function useKeepStaticConnections(): bool
    {
        return false;
    }

    public function mock(): void
    {
        $mock = $this->createStub(VpnProviderFactory::class);
        $mock
            ->method('getProvider')
            ->willReturnCallback(function () {
                return new MockVpnProvider(autoConnectClients: false);
            })
        ;
        static::getContainer()->set(VpnProviderFactory::class, $mock);

        $mock = $this->createStub(PkiProviderFactory::class);
        $mock
            ->method('getProvider')
            ->willReturnCallback(function (Certificate $certificate) {
                $certificateType = $certificate->getCertificateType();

                switch ($certificateType->getCertificateEntity()) {
                    case CertificateEntity::DEVICE:
                        return new DevicesMockPkiProvider();
                    case CertificateEntity::USER:
                        return new TechniciansMockPkiProvider();
                }

                throw new \Exception('Cannot determine mock PKI provider');
            })
        ;
        static::getContainer()->set(PkiProviderFactory::class, $mock);
    }

    public function testThrottle(): void
    {
        $deviceType = $this->getRepository(DeviceType::class)->findOneBy(['name' => 'TK800']);
        $this->getApiClient()->provide(DeviceType::class, ['id' => $deviceType->getId()]);

        $this->loginApi('admin', 'admin');

        $this->getApiClient()->request(
            uri: '/web/api/device/create',
            parameters: [
                'name' => 'Device 1',
                'virtualSubnetCidr' => 29,
                'enabled' => true,
            ],
        );

        $id = $this->getResponseValue('id');
        $vpnIp = $this->getResponseValue('vpnIp');
        $commonName = $this->getResponseValue('certificates.0.certificateSubject');

        $this->getApiClient()->request(
            uri: '/web/api/vpn/connection/status',
        );

        // 1. Initially device should not be connected
        $this->assertFalse($this->isDeviceVpnConnected($id));

        // 2. After querying connection status device should not be connected
        $this->getApiClient()->request(
            uri: '/web/api/vpn/connection/status',
        );
        $this->assertFalse($this->isDeviceVpnConnected($id));

        // 3. Mock state of VPN provider in which device is connected, after querying connection status device should not be connected
        $connectedClient = new VpnConnectedClientsModel();
        $connectedClient->setCommonName($commonName);
        $connectedClient->setVpnIp($vpnIp);
        MockVpnProvider::$connectedClients->add($connectedClient);
        $this->getApiClient()->request(
            uri: '/web/api/vpn/connection/status',
        );
        $this->assertFalse($this->isDeviceVpnConnected($id));

        // 4. Wait 5 seconds, after querying connection status device should be connected
        sleep(5);
        $this->getApiClient()->request(
            uri: '/web/api/vpn/connection/status',
        );
        $this->assertTrue($this->isDeviceVpnConnected($id));

        // 5. After querying connection status again device should still be connected
        $this->getApiClient()->request(
            uri: '/web/api/vpn/connection/status',
        );
        $this->assertTrue($this->isDeviceVpnConnected($id));

        // 6. Mock state of VPN provider in which device is not connected, after querying connection status device should be still connected
        MockVpnProvider::$connectedClients = new VpnConnectedClientsCollection();
        $this->getApiClient()->request(
            uri: '/web/api/vpn/connection/status',
        );
        $this->assertTrue($this->isDeviceVpnConnected($id));

        // 7. Wait 5 seconds, after querying connection status device should not be connected
        sleep(5);
        $this->getApiClient()->request(
            uri: '/web/api/vpn/connection/status',
        );
        $this->assertFalse($this->isDeviceVpnConnected($id));
    }

    protected function isDeviceVpnConnected(int $id): bool
    {
        $queryBuilder = $this->getRepository(Device::class)->createQueryBuilder('d');
        $queryBuilder->select('d.vpnConnected');
        $queryBuilder->andWhere('d.id = :id');
        $queryBuilder->setParameter('id', $id);

        $vpnConnected = $queryBuilder->getQuery()->getSingleScalarResult();

        return 1 === $vpnConnected ? true : false;
    }
}
