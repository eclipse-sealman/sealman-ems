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

namespace App\Security\HttpDigest\Authenticator;

use App\Entity\User;
use App\Security\AuthenticatorCreateTokenHelperTrait;
use App\Security\DeviceAuthenticatorHelperTrait;
use App\Security\Hasher\AesPasswordHasher;
use App\Security\HttpDigest\DigestData;
use App\Security\HttpDigest\Exception\NonceExpiredCustomUserMessageAccountStatusException;
use App\Service\DeviceCredentialsPassportFactory;
use App\Service\Helper\DeviceAuthenticationManagerTrait;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Authenticator\AuthenticatorInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Credentials\CustomCredentials;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;

class HttpDigestAuthenticator implements AuthenticationEntryPointInterface, AuthenticatorInterface
{
    use DeviceAuthenticatorHelperTrait;
    use DeviceAuthenticationManagerTrait;
    use AuthenticatorCreateTokenHelperTrait;

    public function __construct(
        protected AesPasswordHasher $aesPasswordHasher,
        protected string $httpDigestRealmName,
        protected string $httpDigestKey,
        protected DeviceCredentialsPassportFactory $deviceCredentialsPassportFactory,
        protected int $httpDigestNonceValiditySeconds = 300,
        protected ?LoggerInterface $logger = null)
    {
    }

    public function supports(Request $request): ?bool
    {
        /*
        Have to assume that RequestMatcher will filter out all non digest requests
        Have to support all request to respond with WWW-Authenticate when user has not provieded any credentials yet
        As described in RFC https://datatracker.ietf.org/doc/html/rfc2069#section-2.4
        */
        return true;
    }

    public function authenticate(Request $request): Passport
    {
        $header = $request->server->get('PHP_AUTH_DIGEST');

        if (null === $header) {
            // User haven't tried to login yet, disabling creation of  DeviceFailedLoginAttempt
            $this->deviceAuthenticationManager->setStartUnauthorizedResponse(true);

            throw new CustomUserMessageAuthenticationException('Digest credentials missing');
        }

        $digestData = new DigestData($header);

        if (null !== $this->logger) {
            $this->logger->debug(sprintf('Digest Authorization header received from user agent: %s', $header));
        }

        try {
            $digestData->validateAndDecode($this->httpDigestKey, $this->httpDigestRealmName);
        } catch (BadCredentialsException $e) {
            throw new CustomUserMessageAuthenticationException('Digest validation failed');
        }

        // Making sure device failed login attempts has user identifier data if during authentication process exception is thrown (e.g. invalid credentials exception)
        $this->deviceAuthenticationManager->setUserIdentifier($digestData->getUsername());

        $customCredentialChecker = function ($credentials, UserInterface $user) use ($digestData, $request) {
            if (!$user instanceof User) {
                return false;
            }

            if (!$user->getRoleDevice() || $user->getUserIdentifier() !== $digestData->getUsername()) {
                return false;
            }

            $password = $this->aesPasswordHasher->unHash($user->getPassword(), $user->getSalt());

            return $this->verifyPassword($request, $digestData, $user->getUserIdentifier(), $password);
        };

        $customCredentialBadge = new CustomCredentials($customCredentialChecker, '');

        $httpDigestVerifyPassword = function (string $expectedUsername, string $expectedPassword) use ($request, $digestData): bool {
            return $this->verifyPassword($request, $digestData, $expectedUsername, $expectedPassword);
        };

        return $this->deviceCredentialsPassportFactory->createPassport($httpDigestVerifyPassword, $customCredentialBadge);
    }

    protected function verifyPassword(Request $request, DigestData $digestData, string $expectedUsername, string $expectedPassword): bool
    {
        if ($digestData->isNonceExpired()) {
            return false;
        }

        if ($digestData->getUsername() !== $expectedUsername) {
            return false;
        }

        $serverDigestMd5 = $digestData->calculateServerDigest($expectedPassword, $request->getMethod());

        if ($serverDigestMd5 !== $digestData->getResponse()) {
            return false;
        }

        return true;
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        // on success, let the request continue
        return null;
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response
    {
        if (null !== $this->logger) {
            $this->logger->error(sprintf('Authentication exception "%s"', strtr($exception->getMessageKey(), $exception->getMessageData())));
        }

        // When authentication failed try to start again with WWW-Authenticate header
        return $this->start($request, $exception);
    }

    public function start(Request $request, ?AuthenticationException $authException = null): Response
    {
        $authenticateHeader = $this->getUnauthorizedHeaderChallenge();

        if ($authException instanceof NonceExpiredCustomUserMessageAccountStatusException) {
            $authenticateHeader = $authenticateHeader.', stale="true"';
        }

        if (null !== $this->logger) {
            $this->logger->debug(sprintf('WWW-Authenticate header sent to user agent: "%s"', $authenticateHeader));
        }

        $response = new Response();
        $response->headers->set('WWW-Authenticate', $authenticateHeader);
        $response->setStatusCode(401);

        return $response;
    }

    protected function getUnauthorizedHeaderChallenge(): string
    {
        $expiryTime = microtime(true) + $this->httpDigestNonceValiditySeconds * 1000;
        $signatureValue = md5($expiryTime.':'.$this->httpDigestKey);
        $nonceValue = $expiryTime.':'.$signatureValue;
        $nonceValueBase64 = base64_encode($nonceValue);

        return sprintf('Digest realm="%s", qop="auth", nonce="%s"', $this->httpDigestRealmName, $nonceValueBase64);
    }
}
