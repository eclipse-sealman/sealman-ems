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

use App\Security\HttpX509\Authenticator\HttpX509Authenticator;
use App\Service\DeviceAuthenticationManager;
use App\Service\DeviceX509CredentialsPassportFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Core\User\InMemoryUser;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Tests\Utilities\DeviceCommunicationAbstract\Trait\X509CertificateFixtureTrait;
use Tests\Utilities\Utility\Accessor;

/**
 * Testing App\Security\HttpX509\Authenticator\HttpX509Authenticator - the single authenticator for the
 * certificate-based device firewall.
 *
 * It only extracts / normalizes the client certificate from the request (three proxy encodings),
 * writes the subject CN onto DeviceAuthenticationManager and delegates the rest to
 * DeviceX509CredentialsPassportFactory (mocked here). Full request -> token wiring is covered by the
 * DeviceCommunication authentication integration tests.
 */
#[Group('full')]
#[Group('smoke')]
#[Group('Unit')] // To be used in CI parallel tests
class HttpX509AuthenticatorTest extends TestCase
{
    use X509CertificateFixtureTrait;

    private const CERT_PARAM = 'CLIENT_SSL_CERT';
    private const FIREWALL = 'communication_x509_device';

    private DeviceX509CredentialsPassportFactory&\PHPUnit\Framework\MockObject\MockObject $passportFactory;
    private DeviceAuthenticationManager $deviceAuthenticationManager;
    private string $certificatePem;

    protected function setUp(): void
    {
        $this->passportFactory = $this->createMock(DeviceX509CredentialsPassportFactory::class);
        $this->deviceAuthenticationManager = new DeviceAuthenticationManager();
        $this->certificatePem = $this->makeCert($this->makeCa(), ['cn' => 'device-cn', 'key' => $this->reusableKey()]);
    }

    public function testSupportsRequiresANonEmptyCertificateServerParameter(): void
    {
        $authenticator = $this->authenticator();

        $this->assertTrue($authenticator->supports($this->requestWithCertificate($this->certificatePem)));
        $this->assertFalse($authenticator->supports(Request::create('/api/hms/configuration')));
        $this->assertFalse($authenticator->supports($this->requestWithCertificate('')));
    }

    /**
     * @return array<string, array{encoding: 'pem'|'pemWithWhitespace'|'urlEncoded'|'traefikSingleLine'}>
     */
    public static function certificateEncodingProvider(): array
    {
        return [
            'plainPem' => ['encoding' => 'pem'],
            'pemWithSurroundingWhitespace' => ['encoding' => 'pemWithWhitespace'],
            'urlEncodedPem' => ['encoding' => 'urlEncoded'],
            'traefikSingleLineChunk' => ['encoding' => 'traefikSingleLine'],
        ];
    }

    #[DataProvider('certificateEncodingProvider')]
    public function testGetCertificateContentNormalizesEveryProxyEncodingToParseablePem(string $encoding): void
    {
        $raw = match ($encoding) {
            'pem' => $this->certificatePem,
            'pemWithWhitespace' => "  \n\t".$this->certificatePem."\n  ",
            'urlEncoded' => urlencode($this->certificatePem),
            'traefikSingleLine' => str_replace(["\r", "\n"], '', str_replace(['-----BEGIN CERTIFICATE-----', '-----END CERTIFICATE-----'], '', $this->certificatePem)),
            default => throw new \LogicException("Unexpected encoding: {$encoding}"),
        };

        $normalized = Accessor::invoke($this->authenticator(), 'getCertificateContent', [$this->requestWithCertificate($raw)]);

        $this->assertIsString($normalized);
        $this->assertIsArray(openssl_x509_parse($normalized));
    }

    public function testGetCertificateContentReturnsNullWhenParameterIsAbsentOrEmpty(): void
    {
        $authenticator = $this->authenticator();

        $this->assertNull(Accessor::invoke($authenticator, 'getCertificateContent', [Request::create('/x')]));
        $this->assertNull(Accessor::invoke($authenticator, 'getCertificateContent', [$this->requestWithCertificate('')]));
    }

    public function testGetCertificateContentThrowsOnUndecodableContent(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Invalid certificate content.');

        Accessor::invoke($this->authenticator(), 'getCertificateContent', [$this->requestWithCertificate('%%% not a certificate %%%')]);
    }

    public function testAuthenticateThrowsWhenNoCertificateIsPresent(): void
    {
        $this->expectException(BadCredentialsException::class);
        $this->expectExceptionMessage('Certificate missing.');

        $this->authenticator()->authenticate(Request::create('/api/hms/configuration'));
    }

    public function testAuthenticateThrowsWhenTheCertificateHasNoSubjectCn(): void
    {
        $noCnPem = $this->makeCert($this->makeCa(), ['cn' => null, 'key' => $this->reusableKey()]);

        $this->expectException(BadCredentialsException::class);
        $this->expectExceptionMessage('Invalid certificate.');

        $this->authenticator()->authenticate($this->requestWithCertificate($noCnPem));
    }

    public function testAuthenticateStoresTheSubjectCnAndDelegatesToThePassportFactory(): void
    {
        $passport = new SelfValidatingPassport(new UserBadge('device-cn', fn () => new InMemoryUser('deviceX509Credential', null)));
        $this->passportFactory
            ->expects($this->once())
            ->method('createPassport')
            ->with($this->certificatePem)
            ->willReturn($passport);

        $result = $this->authenticator()->authenticate($this->requestWithCertificate($this->certificatePem));

        $this->assertSame($passport, $result);
        $this->assertSame('device-cn', $this->deviceAuthenticationManager->getUserIdentifier());
    }

    public function testOnAuthenticationSuccessLetsTheRequestContinue(): void
    {
        $this->assertNull(
            $this->authenticator()->onAuthenticationSuccess(Request::create('/x'), $this->createMock(TokenInterface::class), self::FIREWALL),
        );
    }

    public function testOnAuthenticationFailureLogsAndReturns401Json(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('error');

        $response = $this->authenticator($logger)->onAuthenticationFailure(Request::create('/x'), new BadCredentialsException('Certificate missing.'));

        $this->assertSame(401, $response->getStatusCode());
        // BadCredentialsException deliberately hides the specific reason behind a generic message key.
        $this->assertJsonStringEqualsJsonString('{"message":"Invalid credentials."}', (string) $response->getContent());
    }

    public function testOnAuthenticationFailureWithoutLoggerStillReturns401(): void
    {
        $response = $this->authenticator(null)->onAuthenticationFailure(Request::create('/x'), new AuthenticationException('nope'));

        $this->assertSame(401, $response->getStatusCode());
    }

    public function testIsInteractive(): void
    {
        $this->assertTrue($this->authenticator()->isInteractive());
    }

    public function testCreateTokenBindsThePassportUserToTheFirewall(): void
    {
        $user = new InMemoryUser('deviceX509Credential', null, ['ROLE_USER']);
        $passport = new SelfValidatingPassport(new UserBadge('deviceX509Credential', fn () => $user));

        $token = $this->authenticator()->createToken($passport, self::FIREWALL);

        $this->assertInstanceOf(UsernamePasswordToken::class, $token);
        $this->assertSame($user, $token->getUser());
        $this->assertSame(self::FIREWALL, $token->getFirewallName());
    }

    private function authenticator(?LoggerInterface $logger = null): HttpX509Authenticator
    {
        $authenticator = new HttpX509Authenticator(self::CERT_PARAM, $this->passportFactory, $logger);
        $authenticator->setDeviceAuthenticationManager($this->deviceAuthenticationManager);

        return $authenticator;
    }

    private function requestWithCertificate(string $certificateContent): Request
    {
        return Request::create('/api/hms/configuration', 'GET', [], [], [], [self::CERT_PARAM => $certificateContent]);
    }
}
