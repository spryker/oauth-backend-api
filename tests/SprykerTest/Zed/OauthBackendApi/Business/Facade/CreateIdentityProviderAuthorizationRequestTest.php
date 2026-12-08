<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\OauthBackendApi\Business\Facade;

use ArrayObject;
use Codeception\Test\Unit;
use Generated\Shared\Transfer\IdentityProviderAuthorizationRequestTransfer;
use Generated\Shared\Transfer\IdentityProviderAuthorizationResponseTransfer;
use Spryker\Shared\OauthBackendApi\OauthBackendApiConfig;
use SprykerTest\Zed\OauthBackendApi\OauthBackendApiBusinessTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group OauthBackendApi
 * @group Business
 * @group Facade
 * @group CreateIdentityProviderAuthorizationRequestTest
 * Add your own group annotations below this line
 */
class CreateIdentityProviderAuthorizationRequestTest extends Unit
{
    protected const string IDENTITY_PROVIDER = 'sso_backend_api_keycloak';

    protected const string SECOND_STRATEGY_IDENTITY_PROVIDER = 'sso_backend_api_entra';

    protected const string IDENTITY_PROVIDER_WITHOUT_STRATEGY = 'sso_backend_api_google';

    protected const string IDENTITY_PROVIDER_WITHOUT_REDIRECT_URIS = 'sso_backend_api_github';

    protected const string APP_REDIRECT_URI = 'com.example.admin:/oauth2redirect';

    protected const string CODE_CHALLENGE = 'E9Melhoa2OwvFrEMTJguCHaoeK1t8URWbuGJSstw-cM';

    protected const string OTHER_AUTHORIZATION_URL = 'https://other-idp.example.com/auth';

    protected OauthBackendApiBusinessTester $tester;

    /**
     * @var \ArrayObject<int, \Generated\Shared\Transfer\IdentityProviderAuthorizationRequestTransfer>
     */
    protected ArrayObject $firstStrategyRequests;

    /**
     * @var \ArrayObject<int, \Generated\Shared\Transfer\IdentityProviderAuthorizationRequestTransfer>
     */
    protected ArrayObject $secondStrategyRequests;

    protected function _before(): void
    {
        parent::_before();

        $this->firstStrategyRequests = new ArrayObject();
        $this->secondStrategyRequests = new ArrayObject();

        $this->tester->haveUserIdentityProviderPlugins([
            $this->tester->createUserIdentityProviderPlugin([
                $this->tester->createIdentityProviderTransfer(static::IDENTITY_PROVIDER, [OauthBackendApiBusinessTester::TEST_REDIRECT_URI, static::APP_REDIRECT_URI]),
                $this->tester->createIdentityProviderTransfer(static::SECOND_STRATEGY_IDENTITY_PROVIDER),
                $this->tester->createIdentityProviderTransfer(static::IDENTITY_PROVIDER_WITHOUT_STRATEGY),
                $this->tester->createIdentityProviderTransfer(static::IDENTITY_PROVIDER_WITHOUT_REDIRECT_URIS, []),
            ]),
        ]);
        $this->tester->haveIdentityProviderAuthorizationStrategyPlugins([
            $this->tester->createIdentityProviderAuthorizationStrategyPlugin(static::IDENTITY_PROVIDER, $this->firstStrategyRequests),
            $this->tester->createIdentityProviderAuthorizationStrategyPlugin(static::SECOND_STRATEGY_IDENTITY_PROVIDER, $this->secondStrategyRequests),
        ]);
    }

    public function testGivenAnApprovedRedirectUriWhenCreatingTheRequestThenTheApplicableStrategyBuildsTheUrl(): void
    {
        // Act
        $identityProviderAuthorizationResponseTransfer = $this->tester->getFacade()->createIdentityProviderAuthorizationRequest(
            $this->createRequestTransfer(static::IDENTITY_PROVIDER, static::APP_REDIRECT_URI),
        );

        // Assert
        $this->assertTrue($identityProviderAuthorizationResponseTransfer->getIsSuccessful());
        $this->assertSame(
            sprintf('%s?provider=%s', OauthBackendApiBusinessTester::TEST_AUTHORIZATION_URL, static::IDENTITY_PROVIDER),
            $identityProviderAuthorizationResponseTransfer->getAuthorizationUrl(),
        );
        $this->assertSame(OauthBackendApiBusinessTester::TEST_STATE, $identityProviderAuthorizationResponseTransfer->getState());
        $this->assertCount(1, $this->firstStrategyRequests);
        $this->assertCount(0, $this->secondStrategyRequests);
    }

    public function testGivenAProviderOfTheSecondStrategyWhenCreatingTheRequestThenOnlyTheSecondStrategyBuildsTheUrl(): void
    {
        // Act
        $identityProviderAuthorizationResponseTransfer = $this->tester->getFacade()->createIdentityProviderAuthorizationRequest(
            $this->createRequestTransfer(static::SECOND_STRATEGY_IDENTITY_PROVIDER, OauthBackendApiBusinessTester::TEST_REDIRECT_URI),
        );

        // Assert
        $this->assertTrue($identityProviderAuthorizationResponseTransfer->getIsSuccessful());
        $this->assertCount(0, $this->firstStrategyRequests);
        $this->assertCount(1, $this->secondStrategyRequests);
    }

    public function testGivenTwoApplicableStrategiesWhenCreatingTheRequestThenTheFirstStrategyBuildsTheUrl(): void
    {
        // Arrange
        $this->tester->haveIdentityProviderAuthorizationStrategyPlugins([
            $this->tester->createIdentityProviderAuthorizationStrategyPlugin(static::IDENTITY_PROVIDER, $this->firstStrategyRequests),
            $this->tester->createIdentityProviderAuthorizationStrategyPlugin(static::IDENTITY_PROVIDER, $this->secondStrategyRequests, static::OTHER_AUTHORIZATION_URL),
        ]);

        // Act
        $identityProviderAuthorizationResponseTransfer = $this->tester->getFacade()->createIdentityProviderAuthorizationRequest(
            $this->createRequestTransfer(static::IDENTITY_PROVIDER, OauthBackendApiBusinessTester::TEST_REDIRECT_URI),
        );

        // Assert
        $this->assertStringStartsWith(OauthBackendApiBusinessTester::TEST_AUTHORIZATION_URL, (string)$identityProviderAuthorizationResponseTransfer->getAuthorizationUrl());
        $this->assertCount(1, $this->firstStrategyRequests);
        $this->assertCount(0, $this->secondStrategyRequests);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function providerThatIsNotListedDataProvider(): array
    {
        return [
            'Back Office provider' => ['sso_zed'],
            'Storefront API provider' => ['sso_api_keycloak'],
        ];
    }

    /**
     * @dataProvider providerThatIsNotListedDataProvider
     */
    public function testGivenAProviderThatIsNotListedWhenCreatingTheRequestThenItIsNotFoundWithoutAskingAStrategy(string $identityProvider): void
    {
        // Act
        $identityProviderAuthorizationResponseTransfer = $this->tester->getFacade()->createIdentityProviderAuthorizationRequest(
            $this->createRequestTransfer($identityProvider, OauthBackendApiBusinessTester::TEST_REDIRECT_URI),
        );

        // Assert
        $this->assertErrorCode(OauthBackendApiConfig::ERROR_CODE_IDENTITY_PROVIDER_NOT_FOUND, $identityProviderAuthorizationResponseTransfer);
        $this->assertCount(0, $this->firstStrategyRequests);
        $this->assertCount(0, $this->secondStrategyRequests);
    }

    public function testGivenAListedProviderNoStrategyServesWhenCreatingTheRequestThenItIsNotFoundAndTheMisconfigurationIsLogged(): void
    {
        // Arrange
        $logRecords = $this->tester->haveApplicationLogRecording();

        // Act
        $identityProviderAuthorizationResponseTransfer = $this->tester->getFacade()->createIdentityProviderAuthorizationRequest(
            $this->createRequestTransfer(static::IDENTITY_PROVIDER_WITHOUT_STRATEGY, OauthBackendApiBusinessTester::TEST_REDIRECT_URI),
        );

        // Assert
        $this->assertErrorCode(OauthBackendApiConfig::ERROR_CODE_IDENTITY_PROVIDER_NOT_FOUND, $identityProviderAuthorizationResponseTransfer);
        $this->assertCount(0, $this->firstStrategyRequests);
        $this->assertCount(0, $this->secondStrategyRequests);
        $this->assertTrue($logRecords->hasErrorThatContains(sprintf('"%s"', static::IDENTITY_PROVIDER_WITHOUT_STRATEGY)));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function unapprovedRedirectUriDataProvider(): array
    {
        return [
            'trailing slash' => [OauthBackendApiBusinessTester::TEST_REDIRECT_URI . '/'],
            'extra path segment' => [OauthBackendApiBusinessTester::TEST_REDIRECT_URI . '/evil'],
            'added query string' => [OauthBackendApiBusinessTester::TEST_REDIRECT_URI . '?next=evil'],
            'other host case' => ['https://ADMIN-TOOL.example.com/auth/callback'],
            'other port' => ['https://admin-tool.example.com:8443/auth/callback'],
            'prefix of an approved address' => ['https://admin-tool.example.com/auth'],
            'unknown address' => ['https://attacker.example.com/callback'],
        ];
    }

    /**
     * @dataProvider unapprovedRedirectUriDataProvider
     */
    public function testGivenAnUnapprovedRedirectUriWhenCreatingTheRequestThenItIsRejectedWithoutAskingAStrategy(string $redirectUri): void
    {
        // Act
        $identityProviderAuthorizationResponseTransfer = $this->tester->getFacade()->createIdentityProviderAuthorizationRequest(
            $this->createRequestTransfer(static::IDENTITY_PROVIDER, $redirectUri),
        );

        // Assert
        $this->assertErrorCode(OauthBackendApiConfig::ERROR_CODE_REDIRECT_URI_NOT_APPROVED, $identityProviderAuthorizationResponseTransfer);
        $this->assertCount(0, $this->firstStrategyRequests);
    }

    public function testGivenAProviderWithoutApprovedRedirectUrisWhenCreatingTheRequestThenItIsRejected(): void
    {
        // Act
        $identityProviderAuthorizationResponseTransfer = $this->tester->getFacade()->createIdentityProviderAuthorizationRequest(
            $this->createRequestTransfer(static::IDENTITY_PROVIDER_WITHOUT_REDIRECT_URIS, OauthBackendApiBusinessTester::TEST_REDIRECT_URI),
        );

        // Assert
        $this->assertErrorCode(OauthBackendApiConfig::ERROR_CODE_REDIRECT_URI_NOT_APPROVED, $identityProviderAuthorizationResponseTransfer);
    }

    public function testGivenAStrategyThatCannotBuildTheUrlWhenCreatingTheRequestThenItIsNotFound(): void
    {
        // Arrange
        $this->tester->haveIdentityProviderAuthorizationStrategyPlugins([
            $this->tester->createIdentityProviderAuthorizationStrategyPlugin(
                static::IDENTITY_PROVIDER,
                $this->firstStrategyRequests,
                OauthBackendApiBusinessTester::TEST_AUTHORIZATION_URL,
                false,
            ),
        ]);

        // Act
        $identityProviderAuthorizationResponseTransfer = $this->tester->getFacade()->createIdentityProviderAuthorizationRequest(
            $this->createRequestTransfer(static::IDENTITY_PROVIDER, OauthBackendApiBusinessTester::TEST_REDIRECT_URI),
        );

        // Assert
        $this->assertErrorCode(OauthBackendApiConfig::ERROR_CODE_IDENTITY_PROVIDER_NOT_FOUND, $identityProviderAuthorizationResponseTransfer);
        $this->assertCount(1, $this->firstStrategyRequests);
    }

    protected function assertErrorCode(
        string $expectedErrorCode,
        IdentityProviderAuthorizationResponseTransfer $identityProviderAuthorizationResponseTransfer
    ): void {
        $this->assertFalse($identityProviderAuthorizationResponseTransfer->getIsSuccessful());
        $this->assertSame($expectedErrorCode, $identityProviderAuthorizationResponseTransfer->getErrorCode());
        $this->assertNull($identityProviderAuthorizationResponseTransfer->getAuthorizationUrl());
    }

    protected function createRequestTransfer(string $identityProvider, string $redirectUri): IdentityProviderAuthorizationRequestTransfer
    {
        return (new IdentityProviderAuthorizationRequestTransfer())
            ->setIdentityProvider($identityProvider)
            ->setRedirectUri($redirectUri)
            ->setCodeChallenge(static::CODE_CHALLENGE);
    }
}
