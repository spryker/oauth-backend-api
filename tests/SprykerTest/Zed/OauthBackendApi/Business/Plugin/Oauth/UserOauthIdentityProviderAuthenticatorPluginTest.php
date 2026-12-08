<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\OauthBackendApi\Business\Plugin\Oauth;

use ArrayObject;
use Codeception\Test\Unit;
use Generated\Shared\Transfer\OauthIdentityProviderAuthenticationRequestTransfer;
use Generated\Shared\Transfer\ResourceOwnerTransfer;
use Spryker\Zed\OauthBackendApi\Communication\Plugin\Oauth\UserOauthIdentityProviderAuthenticatorPlugin;
use Spryker\Zed\OauthBackendApi\OauthBackendApiConfig;
use SprykerTest\Zed\OauthBackendApi\OauthBackendApiBusinessTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group OauthBackendApi
 * @group Business
 * @group Plugin
 * @group Oauth
 * @group UserOauthIdentityProviderAuthenticatorPluginTest
 * Add your own group annotations below this line
 */
class UserOauthIdentityProviderAuthenticatorPluginTest extends Unit
{
    protected const string IDENTITY_PROVIDER = 'sso_backend_api_keycloak';

    protected const string IDENTITY_PROVIDER_WITHOUT_STRATEGY = 'sso_backend_api_google';

    protected const string CODE = 'identity-provider-code';

    protected const string CODE_VERIFIER = 'dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk';

    protected OauthBackendApiBusinessTester $tester;

    /**
     * @var \ArrayObject<int, \Generated\Shared\Transfer\ResourceOwnerRequestTransfer>
     */
    protected ArrayObject $firstStrategyRequests;

    /**
     * @var \ArrayObject<int, \Generated\Shared\Transfer\ResourceOwnerRequestTransfer>
     */
    protected ArrayObject $secondStrategyRequests;

    protected function _before(): void
    {
        parent::_before();

        $this->firstStrategyRequests = new ArrayObject();
        $this->secondStrategyRequests = new ArrayObject();

        $this->tester->haveUserIdentityProviderPlugins([
            $this->tester->createUserIdentityProviderPlugin([
                $this->tester->createIdentityProviderTransfer(static::IDENTITY_PROVIDER),
                $this->tester->createIdentityProviderTransfer(static::IDENTITY_PROVIDER_WITHOUT_STRATEGY),
            ]),
        ]);
    }

    /**
     * @return array<string, array{string|null, bool}>
     */
    public static function requestApplicationDataProvider(): array
    {
        return [
            'Backend API' => [OauthBackendApiConfig::GLUE_BACKEND_API_APPLICATION, true],
            'Storefront API' => ['GLUE_STOREFRONT_API_APPLICATION', false],
            'no application' => [null, false],
        ];
    }

    /**
     * @dataProvider requestApplicationDataProvider
     */
    public function testGivenARequestApplicationWhenCheckingApplicabilityThenOnlyTheBackendApiIsApplicable(
        ?string $requestApplication,
        bool $expectedIsApplicable
    ): void {
        // Act
        $isApplicable = (new UserOauthIdentityProviderAuthenticatorPlugin())->isApplicable(
            $this->createRequestTransfer(static::IDENTITY_PROVIDER, OauthBackendApiBusinessTester::TEST_REDIRECT_URI)
                ->setRequestApplication($requestApplication),
        );

        // Assert
        $this->assertSame($expectedIsApplicable, $isApplicable);
    }

    public function testGivenAValidCodeWhenAuthenticatingThenOnlyTheResourceOwnerOfTheStrategyIsReturned(): void
    {
        // Arrange
        $resourceOwnerTransfer = new ResourceOwnerTransfer();
        $this->haveClientStrategyPlugins($resourceOwnerTransfer);

        // Act
        $oauthIdentityProviderAuthenticationResponseTransfer = (new UserOauthIdentityProviderAuthenticatorPlugin())->authenticate(
            $this->createRequestTransfer(static::IDENTITY_PROVIDER, OauthBackendApiBusinessTester::TEST_REDIRECT_URI),
        );

        // Assert
        $this->assertTrue($oauthIdentityProviderAuthenticationResponseTransfer->getIsSuccessful());
        $this->assertSame($resourceOwnerTransfer, $oauthIdentityProviderAuthenticationResponseTransfer->getResourceOwner());
        $this->assertEqualsCanonicalizing(
            ['isSuccessful', 'resourceOwner'],
            array_keys($oauthIdentityProviderAuthenticationResponseTransfer->modifiedToArray(false, true)),
        );
    }

    public function testGivenAValidCodeWhenAuthenticatingThenTheStrategyGetsTheProviderTheCodeTheVerifierAndTheRedirectUri(): void
    {
        // Arrange
        $this->haveClientStrategyPlugins(new ResourceOwnerTransfer());

        // Act
        (new UserOauthIdentityProviderAuthenticatorPlugin())->authenticate(
            $this->createRequestTransfer(static::IDENTITY_PROVIDER, OauthBackendApiBusinessTester::TEST_REDIRECT_URI),
        );

        // Assert
        $resourceOwnerRequestTransfer = $this->firstStrategyRequests[0];
        $this->assertSame(static::IDENTITY_PROVIDER, $resourceOwnerRequestTransfer->getProvider());
        $this->assertSame(static::CODE, $resourceOwnerRequestTransfer->getCode());
        $this->assertSame(static::CODE_VERIFIER, $resourceOwnerRequestTransfer->getCodeVerifier());
        $this->assertSame(OauthBackendApiBusinessTester::TEST_REDIRECT_URI, $resourceOwnerRequestTransfer->getRedirectUri());
    }

    public function testGivenTwoApplicableStrategiesWhenAuthenticatingThenTheFirstStrategyExchangesTheCode(): void
    {
        // Arrange
        $firstResourceOwnerTransfer = new ResourceOwnerTransfer();
        $this->tester->haveIdentityProviderClientStrategyPlugins([
            $this->tester->createIdentityProviderClientStrategyPlugin(static::IDENTITY_PROVIDER, $firstResourceOwnerTransfer, $this->firstStrategyRequests),
            $this->tester->createIdentityProviderClientStrategyPlugin(static::IDENTITY_PROVIDER, new ResourceOwnerTransfer(), $this->secondStrategyRequests),
        ]);

        // Act
        $oauthIdentityProviderAuthenticationResponseTransfer = (new UserOauthIdentityProviderAuthenticatorPlugin())->authenticate(
            $this->createRequestTransfer(static::IDENTITY_PROVIDER, OauthBackendApiBusinessTester::TEST_REDIRECT_URI),
        );

        // Assert
        $this->assertSame($firstResourceOwnerTransfer, $oauthIdentityProviderAuthenticationResponseTransfer->getResourceOwner());
        $this->assertCount(1, $this->firstStrategyRequests);
        $this->assertCount(0, $this->secondStrategyRequests);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function rejectedRequestDataProvider(): array
    {
        return [
            'Back Office provider' => ['sso_zed', OauthBackendApiBusinessTester::TEST_REDIRECT_URI],
            'Storefront API provider' => ['sso_api_keycloak', OauthBackendApiBusinessTester::TEST_REDIRECT_URI],
            'unapproved redirect URI' => [static::IDENTITY_PROVIDER, OauthBackendApiBusinessTester::TEST_REDIRECT_URI . '/evil'],
        ];
    }

    /**
     * @dataProvider rejectedRequestDataProvider
     */
    public function testGivenARejectedRequestWhenAuthenticatingThenItFailsWithoutExchange(string $identityProvider, string $redirectUri): void
    {
        // Arrange
        $this->haveClientStrategyPlugins(new ResourceOwnerTransfer());

        // Act
        $oauthIdentityProviderAuthenticationResponseTransfer = (new UserOauthIdentityProviderAuthenticatorPlugin())->authenticate(
            $this->createRequestTransfer($identityProvider, $redirectUri),
        );

        // Assert
        $this->assertFalse($oauthIdentityProviderAuthenticationResponseTransfer->getIsSuccessful());
        $this->assertNull($oauthIdentityProviderAuthenticationResponseTransfer->getResourceOwner());
        $this->assertCount(0, $this->firstStrategyRequests);
    }

    public function testGivenAListedProviderNoStrategyServesWhenAuthenticatingThenItFailsAndTheMisconfigurationIsLogged(): void
    {
        // Arrange
        $this->haveClientStrategyPlugins(new ResourceOwnerTransfer());
        $logRecords = $this->tester->haveApplicationLogRecording();

        // Act
        $oauthIdentityProviderAuthenticationResponseTransfer = (new UserOauthIdentityProviderAuthenticatorPlugin())->authenticate(
            $this->createRequestTransfer(static::IDENTITY_PROVIDER_WITHOUT_STRATEGY, OauthBackendApiBusinessTester::TEST_REDIRECT_URI),
        );

        // Assert
        $this->assertFalse($oauthIdentityProviderAuthenticationResponseTransfer->getIsSuccessful());
        $this->assertNull($oauthIdentityProviderAuthenticationResponseTransfer->getResourceOwner());
        $this->assertCount(0, $this->firstStrategyRequests);
        $this->assertTrue($logRecords->hasErrorThatContains(sprintf('"%s"', static::IDENTITY_PROVIDER_WITHOUT_STRATEGY)));
    }

    public function testGivenACodeTheStrategyRejectsWhenAuthenticatingThenItFails(): void
    {
        // Arrange
        $this->haveClientStrategyPlugins(null);

        // Act
        $oauthIdentityProviderAuthenticationResponseTransfer = (new UserOauthIdentityProviderAuthenticatorPlugin())->authenticate(
            $this->createRequestTransfer(static::IDENTITY_PROVIDER, OauthBackendApiBusinessTester::TEST_REDIRECT_URI),
        );

        // Assert
        $this->assertFalse($oauthIdentityProviderAuthenticationResponseTransfer->getIsSuccessful());
        $this->assertNull($oauthIdentityProviderAuthenticationResponseTransfer->getResourceOwner());
        $this->assertCount(1, $this->firstStrategyRequests);
    }

    protected function haveClientStrategyPlugins(?ResourceOwnerTransfer $resourceOwnerTransfer): void
    {
        $this->tester->haveIdentityProviderClientStrategyPlugins([
            $this->tester->createIdentityProviderClientStrategyPlugin(static::IDENTITY_PROVIDER, $resourceOwnerTransfer, $this->firstStrategyRequests),
        ]);
    }

    protected function createRequestTransfer(string $identityProvider, string $redirectUri): OauthIdentityProviderAuthenticationRequestTransfer
    {
        return (new OauthIdentityProviderAuthenticationRequestTransfer())
            ->setIdentityProvider($identityProvider)
            ->setCode(static::CODE)
            ->setCodeVerifier(static::CODE_VERIFIER)
            ->setRedirectUri($redirectUri)
            ->setRequestApplication(OauthBackendApiConfig::GLUE_BACKEND_API_APPLICATION);
    }
}
