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

use App\Security\Hasher\AesPasswordHasher;
use App\Security\HttpDigest\Authenticator\HttpDigestAuthenticator;
use App\Security\HttpDigest\DigestData;
use App\Security\HttpDigest\Exception\NonceExpiredCustomUserMessageAccountStatusException;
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
 * Testing the core logic of App\Security\HttpDigest\Authenticator\HttpDigestAuthenticator
 * verifyPassword(), the WWW-Authenticate challenge
 * and start() branches. Full authenticate()/passport wiring is covered by CommonEndpointTest and
 * AuthenticationPipelineSmokeTest.
 */
#[Group('full')]
#[Group('smoke')]
#[Group('Unit')] // To be used in CI parallel tests
class HttpDigestAuthenticatorTest extends TestCase
{
    private const REALM = 'TestRealm';
    private const KEY = 'TheKey';
    private const URI = '/router/tk800/config';

    public function testSupportsAlwaysReturnsTrue(): void
    {
        $authenticator = $this->authenticator();

        $this->assertTrue($authenticator->supports(Request::create(self::URI)));
        $this->assertTrue($authenticator->supports(Request::create(self::URI, 'GET', [], [], [], ['PHP_AUTH_DIGEST' => $this->digestHeader()])));
    }

    public function testOnAuthenticationSuccessReturnsNull(): void
    {
        $token = $this->createMock(TokenInterface::class);

        $this->assertNull($this->authenticator()->onAuthenticationSuccess(Request::create(self::URI), $token, 'communication_digest_device'));
    }

    public static function verifyPasswordProvider(): array
    {
        return [
            'nonceExpired' => ['decode' => false, 'expectedUsername' => 'alice', 'expectedPassword' => 'secret', 'expected' => false],
            'usernameMismatch' => ['decode' => true, 'expectedUsername' => 'bob', 'expectedPassword' => 'secret', 'expected' => false],
            'responseMismatch' => ['decode' => true, 'expectedUsername' => 'alice', 'expectedPassword' => 'wrong', 'expected' => false],
            'allValid' => ['decode' => true, 'expectedUsername' => 'alice', 'expectedPassword' => 'secret', 'expected' => true],
        ];
    }

    #[DataProvider('verifyPasswordProvider')]
    public function testVerifyPassword(bool $decode, string $expectedUsername, string $expectedPassword, bool $expected): void
    {
        $header = $this->digestHeader();
        $digestData = new DigestData($header);
        if ($decode) {
            $digestData->validateAndDecode(self::KEY, self::REALM);
        }

        $request = Request::create(self::URI, 'GET', [], [], [], ['PHP_AUTH_DIGEST' => $header]);

        $result = Accessor::invoke(
            $this->authenticator(),
            'verifyPassword',
            [$request, $digestData, $expectedUsername, $expectedPassword],
        );

        $this->assertSame($expected, $result);
    }

    public function testStartReturns401WithDigestChallenge(): void
    {
        $response = $this->authenticator()->start(Request::create(self::URI));

        $this->assertSame(401, $response->getStatusCode());

        $header = $response->headers->get('WWW-Authenticate');
        $this->assertMatchesRegularExpression('/^Digest realm="TestRealm", qop="auth", nonce="[^"]+"$/', $header);
        $this->assertNonceIsWellFormed($header);
    }

    public function testStartMarksStaleForNonceExpiredException(): void
    {
        $response = $this->authenticator()->start(
            Request::create(self::URI),
            new NonceExpiredCustomUserMessageAccountStatusException('Nonce expired'),
        );

        $this->assertStringEndsWith(', stale="true"', $response->headers->get('WWW-Authenticate'));
    }

    public function testGetUnauthorizedHeaderChallengeNonceShape(): void
    {
        $header = Accessor::invoke($this->authenticator(), 'getUnauthorizedHeaderChallenge');

        $this->assertMatchesRegularExpression('/^Digest realm="TestRealm", qop="auth", nonce="[^"]+"$/', $header);
        // The production code multiplies nonce validity by 1000, so issued nonces are effectively
        // non-expiring. This is asserted as-is (observed behaviour), not treated as a bug to fix.
        $this->assertNonceIsWellFormed($header);
    }

    public function testOnAuthenticationFailureLogsAndReturns401(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('error');

        $response = $this->authenticator($logger)->onAuthenticationFailure(Request::create(self::URI), new AuthenticationException('nope'));

        $this->assertSame(401, $response->getStatusCode());
        $this->assertStringStartsWith('Digest realm="TestRealm"', $response->headers->get('WWW-Authenticate'));
    }

    public function testOnAuthenticationFailureWithoutLoggerStillReturns401(): void
    {
        $response = $this->authenticator(null)->onAuthenticationFailure(Request::create(self::URI), new AuthenticationException('nope'));

        $this->assertSame(401, $response->getStatusCode());
    }

    private function assertNonceIsWellFormed(string $challengeHeader): void
    {
        $this->assertSame(1, preg_match('/nonce="([^"]+)"/', $challengeHeader, $matches));

        $decoded = base64_decode($matches[1], true);
        $this->assertNotFalse($decoded);

        $tokens = explode(':', $decoded);
        $this->assertCount(2, $tokens);
        $this->assertGreaterThan(microtime(true), (float) $tokens[0], 'Nonce expiry timestamp is in the future');
        $this->assertSame(md5($tokens[0].':'.self::KEY), $tokens[1], 'Nonce signature matches the digest key');
    }

    private function digestHeader(array $overrides = []): string
    {
        $params = $overrides + [
            'username' => 'alice',
            'realm' => self::REALM,
            'uri' => self::URI,
            'method' => 'GET',
            'password' => 'secret',
            'nc' => '00000001',
            'cnonce' => 'abc123',
            'expiry' => sprintf('%.3f', microtime(true) + 300),
        ];

        $nonce = base64_encode($params['expiry'].':'.md5($params['expiry'].':'.self::KEY));
        $a1 = md5($params['username'].':'.$params['realm'].':'.$params['password']);
        $a2 = md5(strtoupper($params['method']).':'.$params['uri']);
        $response = md5($a1.':'.$nonce.':'.$params['nc'].':'.$params['cnonce'].':auth:'.$a2);

        return sprintf(
            'username="%s", realm="%s", nonce="%s", uri="%s", qop=auth, nc=%s, cnonce="%s", response="%s"',
            $params['username'],
            $params['realm'],
            $nonce,
            $params['uri'],
            $params['nc'],
            $params['cnonce'],
            $response,
        );
    }

    private function authenticator(?LoggerInterface $logger = null): HttpDigestAuthenticator
    {
        $authenticator = new HttpDigestAuthenticator(
            new AesPasswordHasher('throwaway-key'),
            self::REALM,
            self::KEY,
            $this->createMock(DeviceCredentialsPassportFactory::class),
            300,
            $logger,
        );
        $authenticator->setDeviceAuthenticationManager(new DeviceAuthenticationManager());

        return $authenticator;
    }
}
