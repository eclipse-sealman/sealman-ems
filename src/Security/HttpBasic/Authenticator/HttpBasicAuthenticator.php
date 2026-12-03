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

namespace App\Security\HttpBasic\Authenticator;

use App\Security\AuthenticatorCreateTokenHelperTrait;
use App\Security\DeviceAuthenticatorHelperTrait;
use App\Service\DeviceCredentialsPassportFactory;
use App\Service\Helper\DeviceAuthenticationManagerTrait;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AuthenticatorInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Credentials\PasswordCredentials;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;

class HttpBasicAuthenticator implements AuthenticationEntryPointInterface, AuthenticatorInterface
{
    use DeviceAuthenticatorHelperTrait;
    use DeviceAuthenticationManagerTrait;
    use AuthenticatorCreateTokenHelperTrait;

    public function __construct(
        protected string $httpBasicRealmName,
        protected DeviceCredentialsPassportFactory $deviceCredentialsPassportFactory,
        protected ?LoggerInterface $logger = null)
    {
    }

    public function getUnauthorizedHeaderChallenge(): string
    {
        return sprintf('Basic realm="%s"', $this->httpBasicRealmName);
    }

    public function start(Request $request, ?AuthenticationException $authException = null): Response
    {
        $response = new Response();
        $response->headers->set('WWW-Authenticate', $this->getUnauthorizedHeaderChallenge());
        $response->setStatusCode(401);

        return $response;
    }

    public function supports(Request $request): ?bool
    {
        return $request->headers->has('PHP_AUTH_USER');
    }

    public function authenticate(Request $request): Passport
    {
        $username = $request->headers->get('PHP_AUTH_USER');
        $password = $request->headers->get('PHP_AUTH_PW', '');

        // Making sure device failed login attempts has user identifier data if during authentication process exception is thrown (e.g. invalid credentials exception)
        $this->deviceAuthenticationManager->setUserIdentifier($username);

        $httpBasicVerifyPassword = function (string $expectedUsername, string $expectedPassword) use ($username, $password): bool {
            return $this->verifyPassword($username, $expectedUsername, $password, $expectedPassword);
        };

        return $this->deviceCredentialsPassportFactory->createPassport($httpBasicVerifyPassword, new PasswordCredentials($password));
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        return null;
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response
    {
        $this->logger?->info('Basic authentication failed for user.', ['username' => $request->headers->get('PHP_AUTH_USER'), 'exception' => $exception]);

        return $this->start($request, $exception);
    }

    protected function verifyPassword(string $username, string $expectedUsername, string $password, string $expectedPassword): bool
    {
        if ($username !== $expectedUsername) {
            return false;
        }

        if ($password !== $expectedPassword) {
            return false;
        }

        return true;
    }
}
