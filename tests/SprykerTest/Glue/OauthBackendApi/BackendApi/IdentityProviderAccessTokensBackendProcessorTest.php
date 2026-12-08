<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerTest\Glue\OauthBackendApi\BackendApi;

use ApiPlatform\Metadata\Post;
use Codeception\Test\Unit;
use Generated\Api\Backend\IdentityProviderAccessTokensBackendResource;
use Generated\Shared\Transfer\IdentityProviderAccessTokenResponseTransfer;
use Generated\Shared\Transfer\OauthResponseTransfer;
use Spryker\ApiPlatform\Exception\GlueApiException;
use Spryker\Glue\OauthBackendApi\Api\Backend\Exception\OauthBackendApiExceptionFactory;
use Spryker\Glue\OauthBackendApi\Api\Backend\Logger\IdentityProviderAuditLoggerInterface;
use Spryker\Glue\OauthBackendApi\Api\Backend\Processor\IdentityProviderAccessTokensBackendProcessor;
use Spryker\Shared\OauthBackendApi\OauthBackendApiConfig;
use Spryker\Zed\OauthBackendApi\Business\OauthBackendApiFacadeInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Covers the audit log of the sign-in. The audit logger has a single consumer, so the container inlines it and the
 * HTTP-level integration tests cannot replace it; the processor is built here directly.
 *
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Glue
 * @group OauthBackendApi
 * @group BackendApi
 * @group IdentityProviderAccessTokensBackendProcessorTest
 * Add your own group annotations below this line
 */
class IdentityProviderAccessTokensBackendProcessorTest extends Unit
{
    protected const string IDENTITY_PROVIDER = 'sso_backend_api_keycloak';

    protected const string URI_VARIABLE_IDENTITY_PROVIDER = 'identityProvider';

    protected const string REDIRECT_URI = 'com.example.admin:/oauth2redirect';

    protected const string AUDIT_LOG_SUCCESSFUL_LOGIN = 'successful';

    protected const string AUDIT_LOG_FAILED_LOGIN = 'failed';

    protected const string ACCESS_TOKEN = 'eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9';

    /**
     * @var list<array{string, string}>
     */
    protected array $auditLogs = [];

    protected function _before(): void
    {
        parent::_before();

        $this->auditLogs = [];
    }

    public function testGivenAnIssuedTokenWhenProcessingThenASuccessfulLoginIsLoggedAndOnlyTheAccessTokenIsReturned(): void
    {
        // Arrange
        $processor = $this->createProcessor((new IdentityProviderAccessTokenResponseTransfer())->setIsSuccessful(true)->setOauthResponse(
            (new OauthResponseTransfer())->setIsValid(true)->setAccessToken(static::ACCESS_TOKEN)->setRefreshToken('refresh-token')->setTokenType('Bearer')->setExpiresIn(3600),
        ));

        // Act
        $resource = $processor->process($this->createResource(), new Post(), [static::URI_VARIABLE_IDENTITY_PROVIDER => static::IDENTITY_PROVIDER], $this->createContext());

        // Assert
        $this->assertSame([[static::AUDIT_LOG_SUCCESSFUL_LOGIN, static::IDENTITY_PROVIDER]], $this->auditLogs);
        $this->assertInstanceOf(IdentityProviderAccessTokensBackendResource::class, $resource);
        $this->assertSame(static::ACCESS_TOKEN, $resource->accessToken);
        $this->assertFalse(property_exists($resource, 'refreshToken'));
    }

    /**
     * @return array<string, array{string|null, int, string}>
     */
    public static function errorCodeDataProvider(): array
    {
        return [
            'rejected code or unresolved user' => [OauthBackendApiConfig::ERROR_CODE_AUTHENTICATION_FAILED, Response::HTTP_UNAUTHORIZED, '003'],
            'no error code' => [null, Response::HTTP_UNAUTHORIZED, '003'],
            'unknown identity provider' => [OauthBackendApiConfig::ERROR_CODE_IDENTITY_PROVIDER_NOT_FOUND, Response::HTTP_NOT_FOUND, '006'],
            'unapproved redirect URI' => [OauthBackendApiConfig::ERROR_CODE_REDIRECT_URI_NOT_APPROVED, Response::HTTP_UNPROCESSABLE_ENTITY, '007'],
        ];
    }

    /**
     * @dataProvider errorCodeDataProvider
     */
    public function testGivenAFailedSignInWhenProcessingThenAFailedLoginIsLoggedAndTheMatchingErrorIsReturned(
        ?string $errorCode,
        int $expectedStatus,
        string $expectedResponseCode
    ): void {
        // Arrange
        $processor = $this->createProcessor((new IdentityProviderAccessTokenResponseTransfer())->setIsSuccessful(false)->setErrorCode($errorCode));

        // Act
        $glueApiException = $this->processExpectingException($processor);

        // Assert
        $this->assertSame($expectedStatus, $glueApiException->getStatusCode());
        $this->assertSame($expectedResponseCode, $glueApiException->getErrorCode());
        $this->assertSame([[static::AUDIT_LOG_FAILED_LOGIN, static::IDENTITY_PROVIDER]], $this->auditLogs);
    }

    public function testGivenASuccessfulResponseWithoutAnOauthResponseWhenProcessingThenAFailedLoginIsLogged(): void
    {
        // Arrange
        $processor = $this->createProcessor((new IdentityProviderAccessTokenResponseTransfer())->setIsSuccessful(true));

        // Act
        $glueApiException = $this->processExpectingException($processor);

        // Assert
        $this->assertSame(Response::HTTP_UNAUTHORIZED, $glueApiException->getStatusCode());
        $this->assertSame([[static::AUDIT_LOG_FAILED_LOGIN, static::IDENTITY_PROVIDER]], $this->auditLogs);
    }

    protected function processExpectingException(IdentityProviderAccessTokensBackendProcessor $processor): GlueApiException
    {
        try {
            $processor->process($this->createResource(), new Post(), [static::URI_VARIABLE_IDENTITY_PROVIDER => static::IDENTITY_PROVIDER], $this->createContext());
        } catch (GlueApiException $glueApiException) {
            return $glueApiException;
        }

        $this->fail('The processor did not reject the sign-in.');
    }

    protected function createProcessor(
        IdentityProviderAccessTokenResponseTransfer $identityProviderAccessTokenResponseTransfer
    ): IdentityProviderAccessTokensBackendProcessor {
        $oauthBackendApiFacadeMock = $this->createMock(OauthBackendApiFacadeInterface::class);
        $oauthBackendApiFacadeMock->method('createIdentityProviderAccessToken')->willReturn($identityProviderAccessTokenResponseTransfer);

        return new IdentityProviderAccessTokensBackendProcessor(
            $oauthBackendApiFacadeMock,
            $this->createRecordingAuditLogger(),
            new OauthBackendApiExceptionFactory(),
        );
    }

    protected function createRecordingAuditLogger(): IdentityProviderAuditLoggerInterface
    {
        $auditLoggerMock = $this->createMock(IdentityProviderAuditLoggerInterface::class);
        $auditLoggerMock->method('addSuccessfulLoginAuditLog')->willReturnCallback(function (string $identityProvider): void {
            $this->auditLogs[] = [static::AUDIT_LOG_SUCCESSFUL_LOGIN, $identityProvider];
        });
        $auditLoggerMock->method('addFailedLoginAuditLog')->willReturnCallback(function (string $identityProvider): void {
            $this->auditLogs[] = [static::AUDIT_LOG_FAILED_LOGIN, $identityProvider];
        });

        return $auditLoggerMock;
    }

    protected function createResource(): IdentityProviderAccessTokensBackendResource
    {
        $resource = new IdentityProviderAccessTokensBackendResource();
        $resource->code = 'identity-provider-code';
        $resource->codeVerifier = 'dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk';
        $resource->redirectUri = static::REDIRECT_URI;

        return $resource;
    }

    /**
     * @return array<string, mixed>
     */
    protected function createContext(): array
    {
        return ['request' => Request::create('/identity-providers/sso_backend_api_keycloak/access-tokens', 'POST')];
    }
}
