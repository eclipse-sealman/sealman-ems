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

namespace Tests\Suites\Unit\DeviceAuthentication;

use App\Security\HttpBasic\Authenticator\HttpBasicAuthenticator;
use App\Service\DeviceAuthenticationManager;
use App\Service\DeviceCredentialsPassportFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Tests\Utilities\Utility\Accessor;

/**
 * Testing the core logic of App\Security\HttpBasic\Authenticator\HttpBasicAuthenticator
 * Full authenticate()/passport wiring is covered by
 * CommonEndpointTest and AuthenticationPipelineSmokeTest.
 */
#[Group('full')]
#[Group('smoke')]
#[Group('Unit')] // To be used in CI parallel tests
class HttpBasicAuthenticatorTest extends TestCase
{
    private const REALM = 'TestRealm';

    public function testSupportsRequiresPhpAuthUserHeader(): void
    {
        $authenticator = $this->authenticator();

        $withHeader = Request::create('/x', 'GET', [], [], [], ['PHP_AUTH_USER' => 'alice']);
        $withoutHeader = Request::create('/x');

        $this->assertTrue($authenticator->supports($withHeader));
        $this->assertFalse($authenticator->supports($withoutHeader));
    }

    public function testGetUnauthorizedHeaderChallenge(): void
    {
        $this->assertSame('Basic realm="TestRealm"', $this->authenticator()->getUnauthorizedHeaderChallenge());
    }

    public function testStartReturns401WithBasicChallenge(): void
    {
        $response = $this->authenticator()->start(Request::create('/x'));

        $this->assertSame(401, $response->getStatusCode());
        $this->assertSame('Basic realm="TestRealm"', $response->headers->get('WWW-Authenticate'));
    }

    public function testOnAuthenticationSuccessReturnsNull(): void
    {
        $token = $this->createMock(TokenInterface::class);

        $this->assertNull($this->authenticator()->onAuthenticationSuccess(Request::create('/x'), $token, 'communication_basic_device'));
    }

    public function testOnAuthenticationFailureLogsAndReturns401(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger
            ->expects($this->once())
            ->method('info')
            ->with('Basic authentication failed for user.', $this->arrayHasKey('username'));

        $authenticator = $this->authenticator($logger);
        $request = Request::create('/x', 'GET', [], [], [], ['PHP_AUTH_USER' => 'alice']);

        $response = $authenticator->onAuthenticationFailure($request, new AuthenticationException('nope'));

        $this->assertSame(401, $response->getStatusCode());
        $this->assertSame('Basic realm="TestRealm"', $response->headers->get('WWW-Authenticate'));
    }

    public function testOnAuthenticationFailureWithoutLoggerStillReturns401(): void
    {
        $authenticator = $this->authenticator(null);

        $response = $authenticator->onAuthenticationFailure(Request::create('/x'), new AuthenticationException('nope'));

        $this->assertSame(401, $response->getStatusCode());
    }

    public static function verifyPasswordProvider(): array
    {
        return [
            'usernameMismatch' => ['username' => 'alice', 'expectedUsername' => 'bob', 'password' => 's', 'expectedPassword' => 's', 'expected' => false],
            'passwordMismatch' => ['username' => 'alice', 'expectedUsername' => 'alice', 'password' => 's', 'expectedPassword' => 'other', 'expected' => false],
            'bothMatch' => ['username' => 'alice', 'expectedUsername' => 'alice', 'password' => 's', 'expectedPassword' => 's', 'expected' => true],
            'bothMismatch' => ['username' => 'alice', 'expectedUsername' => 'bob', 'password' => 's', 'expectedPassword' => 'other', 'expected' => false],
        ];
    }

    #[DataProvider('verifyPasswordProvider')]
    public function testVerifyPassword(string $username, string $expectedUsername, string $password, string $expectedPassword, bool $expected): void
    {
        $result = Accessor::invoke(
            $this->authenticator(),
            'verifyPassword',
            [$username, $expectedUsername, $password, $expectedPassword],
        );

        $this->assertSame($expected, $result);
    }

    private function authenticator(?LoggerInterface $logger = null): HttpBasicAuthenticator
    {
        $authenticator = new HttpBasicAuthenticator(
            self::REALM,
            $this->createMock(DeviceCredentialsPassportFactory::class),
            $logger,
        );
        $authenticator->setDeviceAuthenticationManager(new DeviceAuthenticationManager());

        return $authenticator;
    }
}
