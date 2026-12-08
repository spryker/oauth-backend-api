<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\OauthBackendApi\Business\Facade;

use ArrayObject;
use Codeception\Test\Unit;
use Generated\Shared\Transfer\GlueAuthenticationRequestContextTransfer;
use Generated\Shared\Transfer\GlueAuthenticationRequestTransfer;
use Generated\Shared\Transfer\IdentityProviderAccessTokenRequestTransfer;
use Generated\Shared\Transfer\IdentityProviderAccessTokenResponseTransfer;
use Generated\Shared\Transfer\OauthRequestTransfer;
use Generated\Shared\Transfer\ResourceOwnerTransfer;
use Generated\Shared\Transfer\UserTransfer;
use Spryker\Shared\Kernel\Container\GlobalContainer;
use Spryker\Shared\OauthBackendApi\OauthBackendApiConfig;
use Spryker\Zed\Authentication\AuthenticationDependencyProvider;
use Spryker\Zed\AuthenticationOauth\Communication\Plugin\OauthAuthenticationServerPlugin;
use Spryker\Zed\Oauth\Communication\Plugin\Oauth\UserIdentityProviderOauthRequestGrantTypeConfigurationProviderPlugin;
use Spryker\Zed\Oauth\Communication\Plugin\Oauth\UserPasswordOauthRequestGrantTypeConfigurationProviderPlugin;
use Spryker\Zed\Oauth\OauthDependencyProvider;
use Spryker\Zed\OauthBackendApi\Communication\Plugin\Oauth\UserOauthIdentityProviderAuthenticatorPlugin;
use Spryker\Zed\OauthBackendApi\OauthBackendApiConfig as ZedOauthBackendApiConfig;
use Spryker\Zed\OauthUserConnector\Communication\Plugin\Oauth\UserIdentityProviderOauthScopeProviderPlugin;
use Spryker\Zed\OauthUserConnector\Communication\Plugin\Oauth\UserIdentityProviderOauthUserProviderPlugin;
use Spryker\Zed\OauthUserConnector\Communication\Plugin\Oauth\UserOauthScopeProviderPlugin;
use Spryker\Zed\OauthUserConnector\Communication\Plugin\Oauth\UserOauthUserProviderPlugin;
use Spryker\Zed\OauthUserConnector\OauthUserConnectorDependencyProvider;
use SprykerTest\Zed\OauthBackendApi\OauthBackendApiBusinessTester;

/**
 * Runs the real token server: Authentication, AuthenticationOauth, Oauth and the OauthUserConnector providers.
 * Only the identity provider (client strategy) and the user resolver of SecurityOauthUser are stubs.
 *
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group OauthBackendApi
 * @group Business
 * @group Facade
 * @group CreateIdentityProviderAccessTokenTest
 * Add your own group annotations below this line
 */
class CreateIdentityProviderAccessTokenTest extends Unit
{
    protected const string IDENTITY_PROVIDER = 'sso_backend_api_keycloak';

    protected const string CODE = 'identity-provider-code';

    protected const string CODE_VERIFIER = 'dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk';

    protected const string GRANT_TYPE_PASSWORD = 'password';

    protected const string USER_PASSWORD = 'Sso-User!7x9Q';

    /**
     * @uses \Orm\Zed\User\Persistence\Map\SpyUserTableMap::COL_STATUS_BLOCKED
     */
    protected const string USER_STATUS_BLOCKED = 'blocked';

    protected const string SCOPE_BACK_OFFICE_USER = 'back-office-user';

    protected OauthBackendApiBusinessTester $tester;

    /**
     * @var \ArrayObject<int, \Generated\Shared\Transfer\ResourceOwnerRequestTransfer>
     */
    protected ArrayObject $clientStrategyRequests;

    protected function _before(): void
    {
        parent::_before();

        $this->tester->getContainer()->set('locale', 'de_DE');
        GlobalContainer::setContainer($this->tester->getContainer());
        $this->clientStrategyRequests = new ArrayObject();
        $this->tester->haveDefaultOauthClient();

        $this->tester->haveUserIdentityProviderPlugins([
            $this->tester->createUserIdentityProviderPlugin([$this->tester->createIdentityProviderTransfer(static::IDENTITY_PROVIDER)]),
        ]);
        $this->tester->setDependency(AuthenticationDependencyProvider::PLUGINS_AUTHENTICATION_SERVER, [new OauthAuthenticationServerPlugin()]);
        $this->tester->setDependency(OauthDependencyProvider::PLUGINS_OAUTH_REQUEST_GRANT_TYPE_CONFIGURATION_PROVIDER, [
            new UserPasswordOauthRequestGrantTypeConfigurationProviderPlugin(),
            new UserIdentityProviderOauthRequestGrantTypeConfigurationProviderPlugin(),
        ]);
        $this->tester->setDependency(OauthDependencyProvider::PLUGINS_OAUTH_IDENTITY_PROVIDER_AUTHENTICATOR, [
            new UserOauthIdentityProviderAuthenticatorPlugin(),
        ]);
        $this->tester->setDependency(OauthDependencyProvider::PLUGINS_OAUTH_USER_PROVIDER, [
            new UserOauthUserProviderPlugin(),
            new UserIdentityProviderOauthUserProviderPlugin(),
        ]);
        $this->tester->setDependency(OauthDependencyProvider::PLUGIN_SCOPE_PROVIDER, [
            new UserOauthScopeProviderPlugin(),
            new UserIdentityProviderOauthScopeProviderPlugin(),
        ]);
    }

    public function testGivenAValidCodeWhenCreatingTheTokenThenAUserTokenWithoutRefreshTokenIsIssuedWithThePasswordTokenSubjectAndScopes(): void
    {
        // Arrange
        $userTransfer = $this->tester->haveUser([UserTransfer::PASSWORD => static::USER_PASSWORD]);
        $this->haveResolvedUser($userTransfer);
        $passwordAccessToken = $this->createPasswordAccessToken($userTransfer);

        // Act
        $identityProviderAccessTokenResponseTransfer = $this->tester->getFacade()->createIdentityProviderAccessToken(
            $this->createRequestTransfer(OauthBackendApiBusinessTester::TEST_REDIRECT_URI),
        );

        // Assert
        $oauthResponseTransfer = $identityProviderAccessTokenResponseTransfer->getOauthResponseOrFail();
        $this->assertTrue($identityProviderAccessTokenResponseTransfer->getIsSuccessful());
        $this->assertNotEmpty($oauthResponseTransfer->getAccessToken());
        $this->assertNull($oauthResponseTransfer->getRefreshToken());
        $this->assertSame($this->getAccessTokenSubject($passwordAccessToken), $this->getAccessTokenSubject((string)$oauthResponseTransfer->getAccessToken()));
        $this->assertEqualsCanonicalizing($this->getAccessTokenScopes($passwordAccessToken), $this->getAccessTokenScopes((string)$oauthResponseTransfer->getAccessToken()));
        $this->assertContains(static::SCOPE_BACK_OFFICE_USER, $this->getAccessTokenScopes((string)$oauthResponseTransfer->getAccessToken()));
    }

    public function testGivenAValidCodeWhenCreatingTheTokenThenTheStrategyGetsTheProviderTheCodeTheVerifierAndTheRedirectUri(): void
    {
        // Arrange
        $this->haveResolvedUser($this->tester->haveUser());

        // Act
        $this->tester->getFacade()->createIdentityProviderAccessToken($this->createRequestTransfer(OauthBackendApiBusinessTester::TEST_REDIRECT_URI));

        // Assert
        $this->assertCount(1, $this->clientStrategyRequests);
        $this->assertSame(static::IDENTITY_PROVIDER, $this->clientStrategyRequests[0]->getProvider());
        $this->assertSame(static::CODE, $this->clientStrategyRequests[0]->getCode());
        $this->assertSame(static::CODE_VERIFIER, $this->clientStrategyRequests[0]->getCodeVerifier());
        $this->assertSame(OauthBackendApiBusinessTester::TEST_REDIRECT_URI, $this->clientStrategyRequests[0]->getRedirectUri());
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function rejectedRequestDataProvider(): array
    {
        return [
            'Storefront API provider' => ['sso_api_keycloak', OauthBackendApiBusinessTester::TEST_REDIRECT_URI, OauthBackendApiConfig::ERROR_CODE_IDENTITY_PROVIDER_NOT_FOUND],
            'Back Office provider' => ['sso_zed', OauthBackendApiBusinessTester::TEST_REDIRECT_URI, OauthBackendApiConfig::ERROR_CODE_IDENTITY_PROVIDER_NOT_FOUND],
            'trailing slash' => [static::IDENTITY_PROVIDER, OauthBackendApiBusinessTester::TEST_REDIRECT_URI . '/', OauthBackendApiConfig::ERROR_CODE_REDIRECT_URI_NOT_APPROVED],
            'other port' => [static::IDENTITY_PROVIDER, 'https://admin-tool.example.com:8443/auth/callback', OauthBackendApiConfig::ERROR_CODE_REDIRECT_URI_NOT_APPROVED],
        ];
    }

    /**
     * @dataProvider rejectedRequestDataProvider
     */
    public function testGivenARejectedRequestWhenCreatingTheTokenThenTheErrorCodeIsReturnedAndNoCodeIsExchanged(
        string $identityProvider,
        string $redirectUri,
        string $expectedErrorCode
    ): void {
        // Arrange
        $this->haveResolvedUser($this->tester->haveUser());

        // Act
        $identityProviderAccessTokenResponseTransfer = $this->tester->getFacade()->createIdentityProviderAccessToken(
            $this->createRequestTransfer($redirectUri)->setIdentityProvider($identityProvider),
        );

        // Assert
        $this->assertErrorCode($expectedErrorCode, $identityProviderAccessTokenResponseTransfer);
        $this->assertCount(0, $this->clientStrategyRequests);
    }

    /**
     * @return array<string, array{\Generated\Shared\Transfer\IdentityProviderAccessTokenRequestTransfer}>
     */
    public static function incompleteRequestDataProvider(): array
    {
        $requestTransfer = (new IdentityProviderAccessTokenRequestTransfer())
            ->setIdentityProvider(static::IDENTITY_PROVIDER)
            ->setRedirectUri(OauthBackendApiBusinessTester::TEST_REDIRECT_URI);

        return [
            'no code' => [(clone $requestTransfer)->setCodeVerifier(static::CODE_VERIFIER)],
            'no code verifier' => [(clone $requestTransfer)->setCode(static::CODE)],
        ];
    }

    /**
     * @dataProvider incompleteRequestDataProvider
     */
    public function testGivenARequestWithoutCodeOrVerifierWhenCreatingTheTokenThenTheAuthenticationFailsWithoutAnExchange(
        IdentityProviderAccessTokenRequestTransfer $identityProviderAccessTokenRequestTransfer
    ): void {
        // Arrange
        $this->haveResolvedUser($this->tester->haveUser());

        // Act
        $identityProviderAccessTokenResponseTransfer = $this->tester->getFacade()->createIdentityProviderAccessToken($identityProviderAccessTokenRequestTransfer);

        // Assert
        $this->assertErrorCode(OauthBackendApiConfig::ERROR_CODE_AUTHENTICATION_FAILED, $identityProviderAccessTokenResponseTransfer);
        $this->assertCount(0, $this->clientStrategyRequests);
    }

    public function testGivenACodeTheIdentityProviderRejectsWhenCreatingTheTokenThenTheAuthenticationFailsAndTheOauthErrorIsLogged(): void
    {
        // Arrange
        $this->tester->haveIdentityProviderClientStrategyPlugins([
            $this->tester->createIdentityProviderClientStrategyPlugin(static::IDENTITY_PROVIDER, null, $this->clientStrategyRequests),
        ]);
        $this->tester->setDependency(OauthUserConnectorDependencyProvider::PLUGINS_OAUTH_USER_RESOURCE_OWNER_RESOLVER, [
            $this->tester->createOauthUserResourceOwnerResolverPlugin($this->tester->haveUser()),
        ]);
        $logRecords = $this->tester->haveApplicationLogRecording();

        // Act
        $identityProviderAccessTokenResponseTransfer = $this->tester->getFacade()->createIdentityProviderAccessToken(
            $this->createRequestTransfer(OauthBackendApiBusinessTester::TEST_REDIRECT_URI),
        );

        // Assert
        $this->assertErrorCode(OauthBackendApiConfig::ERROR_CODE_AUTHENTICATION_FAILED, $identityProviderAccessTokenResponseTransfer);
        $this->assertCount(1, $this->clientStrategyRequests);
        $this->assertTrue($logRecords->hasWarningThatContains(sprintf('"%s"', static::IDENTITY_PROVIDER)));
        $this->assertFalse($logRecords->hasWarningThatContains(static::CODE_VERIFIER));
    }

    public function testGivenNoApplicableAuthenticatorWhenCreatingTheTokenThenTheAuthenticationFailsAndTheOauthErrorIsLogged(): void
    {
        // Arrange
        $this->haveResolvedUser($this->tester->haveUser());
        $this->tester->setDependency(OauthDependencyProvider::PLUGINS_OAUTH_IDENTITY_PROVIDER_AUTHENTICATOR, []);
        $logRecords = $this->tester->haveApplicationLogRecording();

        // Act
        $identityProviderAccessTokenResponseTransfer = $this->tester->getFacade()->createIdentityProviderAccessToken(
            $this->createRequestTransfer(OauthBackendApiBusinessTester::TEST_REDIRECT_URI),
        );

        // Assert
        $this->assertErrorCode(OauthBackendApiConfig::ERROR_CODE_AUTHENTICATION_FAILED, $identityProviderAccessTokenResponseTransfer);
        $this->assertCount(0, $this->clientStrategyRequests);
        $this->assertTrue($logRecords->hasWarningThatContains(sprintf('"%s"', static::IDENTITY_PROVIDER)));
    }

    public function testGivenAResolvedUserThatIsNotActiveWhenCreatingTheTokenThenTheAuthenticationFails(): void
    {
        // Arrange
        $this->haveResolvedUser($this->tester->haveUser([UserTransfer::STATUS => static::USER_STATUS_BLOCKED]));

        // Act
        $identityProviderAccessTokenResponseTransfer = $this->tester->getFacade()->createIdentityProviderAccessToken(
            $this->createRequestTransfer(OauthBackendApiBusinessTester::TEST_REDIRECT_URI),
        );

        // Assert
        $this->assertErrorCode(OauthBackendApiConfig::ERROR_CODE_AUTHENTICATION_FAILED, $identityProviderAccessTokenResponseTransfer);
    }

    protected function haveResolvedUser(UserTransfer $userTransfer): void
    {
        $this->tester->haveIdentityProviderClientStrategyPlugins([
            $this->tester->createIdentityProviderClientStrategyPlugin(
                static::IDENTITY_PROVIDER,
                (new ResourceOwnerTransfer())->setProvider(static::IDENTITY_PROVIDER)->setId('keycloak-user-1')->setEmail($userTransfer->getUsername()),
                $this->clientStrategyRequests,
            ),
        ]);
        $this->tester->setDependency(OauthUserConnectorDependencyProvider::PLUGINS_OAUTH_USER_RESOURCE_OWNER_RESOLVER, [
            $this->tester->createOauthUserResourceOwnerResolverPlugin($userTransfer),
        ]);
    }

    protected function createPasswordAccessToken(UserTransfer $userTransfer): string
    {
        $glueAuthenticationResponseTransfer = $this->tester->getLocator()->authentication()->facade()->authenticate(
            (new GlueAuthenticationRequestTransfer())
                ->setOauthRequest(
                    (new OauthRequestTransfer())
                        ->setGrantType(static::GRANT_TYPE_PASSWORD)
                        ->setUsername($userTransfer->getUsername())
                        ->setPassword(static::USER_PASSWORD),
                )
                ->setRequestContext((new GlueAuthenticationRequestContextTransfer())->setRequestApplication(ZedOauthBackendApiConfig::GLUE_BACKEND_API_APPLICATION)),
        );
        $oauthResponseTransfer = $glueAuthenticationResponseTransfer->getOauthResponseOrFail();

        $this->assertTrue($oauthResponseTransfer->getIsValid(), (string)$oauthResponseTransfer->getError()?->getMessage());

        return (string)$oauthResponseTransfer->getAccessToken();
    }

    protected function assertErrorCode(
        string $expectedErrorCode,
        IdentityProviderAccessTokenResponseTransfer $identityProviderAccessTokenResponseTransfer
    ): void {
        $this->assertFalse($identityProviderAccessTokenResponseTransfer->getIsSuccessful());
        $this->assertSame($expectedErrorCode, $identityProviderAccessTokenResponseTransfer->getErrorCode());
        $this->assertNull($identityProviderAccessTokenResponseTransfer->getOauthResponse());
    }

    protected function createRequestTransfer(string $redirectUri): IdentityProviderAccessTokenRequestTransfer
    {
        return (new IdentityProviderAccessTokenRequestTransfer())
            ->setIdentityProvider(static::IDENTITY_PROVIDER)
            ->setCode(static::CODE)
            ->setCodeVerifier(static::CODE_VERIFIER)
            ->setRedirectUri($redirectUri);
    }

    /**
     * @return list<string>
     */
    protected function getAccessTokenScopes(string $accessToken): array
    {
        return $this->getAccessTokenPayload($accessToken)['scopes'] ?? [];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getAccessTokenSubject(string $accessToken): array
    {
        return (array)json_decode((string)($this->getAccessTokenPayload($accessToken)['sub'] ?? ''), true);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getAccessTokenPayload(string $accessToken): array
    {
        return (array)json_decode((string)base64_decode(strtr(explode('.', $accessToken)[1], '-_', '+/')), true);
    }
}
