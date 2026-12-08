<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\OauthBackendApi;

use ArrayObject;
use Codeception\Actor;
use Generated\Shared\Transfer\IdentityProviderAuthorizationRequestTransfer;
use Generated\Shared\Transfer\IdentityProviderAuthorizationResponseTransfer;
use Generated\Shared\Transfer\IdentityProviderTransfer;
use Generated\Shared\Transfer\OauthUserResolveRequestTransfer;
use Generated\Shared\Transfer\OauthUserResolveResponseTransfer;
use Generated\Shared\Transfer\ResourceOwnerRequestTransfer;
use Generated\Shared\Transfer\ResourceOwnerResponseTransfer;
use Generated\Shared\Transfer\ResourceOwnerTransfer;
use Generated\Shared\Transfer\UserTransfer;
use Orm\Zed\Oauth\Persistence\SpyOauthClientQuery;
use Spryker\Zed\Oauth\OauthConfig;
use Spryker\Zed\OauthBackendApi\OauthBackendApiDependencyProvider;
use Spryker\Zed\OauthBackendApiExtension\Dependency\Plugin\IdentityProviderAuthorizationStrategyPluginInterface;
use Spryker\Zed\OauthBackendApiExtension\Dependency\Plugin\IdentityProviderClientStrategyPluginInterface;
use Spryker\Zed\OauthBackendApiExtension\Dependency\Plugin\UserIdentityProviderPluginInterface;
use Spryker\Zed\OauthUserConnectorExtension\Dependency\Plugin\OauthUserResourceOwnerResolverPluginInterface;

/**
 * Inherited Methods
 *
 * @method void wantToTest($text)
 * @method void wantTo($text)
 * @method void execute($callable)
 * @method void expectTo($prediction)
 * @method void expect($prediction)
 * @method void amGoingTo($argumentation)
 * @method void am($role)
 * @method void lookForwardTo($achieveValue)
 * @method void comment($description)
 * @method void pause($vars = [])
 * @method \Spryker\Zed\OauthBackendApi\Business\OauthBackendApiFacadeInterface getFacade()
 *
 * @SuppressWarnings(PHPMD)
 */
class OauthBackendApiBusinessTester extends Actor
{
    use _generated\OauthBackendApiBusinessTesterActions;

    public const string TEST_REDIRECT_URI = 'https://admin-tool.example.com/auth/callback';

    public const string TEST_AUTHORIZATION_URL = 'https://idp.example.com/auth';

    public const string TEST_STATE = 'test_0123456789abcdef';

    /**
     * @param list<\Spryker\Zed\OauthBackendApiExtension\Dependency\Plugin\UserIdentityProviderPluginInterface> $userIdentityProviderPlugins
     */
    public function haveUserIdentityProviderPlugins(array $userIdentityProviderPlugins): void
    {
        $this->setDependency(OauthBackendApiDependencyProvider::PLUGINS_USER_IDENTITY_PROVIDER, $userIdentityProviderPlugins);
    }

    /**
     * @param list<\Spryker\Zed\OauthBackendApiExtension\Dependency\Plugin\IdentityProviderAuthorizationStrategyPluginInterface> $identityProviderAuthorizationStrategyPlugins
     */
    public function haveIdentityProviderAuthorizationStrategyPlugins(array $identityProviderAuthorizationStrategyPlugins): void
    {
        $this->setDependency(OauthBackendApiDependencyProvider::PLUGINS_IDENTITY_PROVIDER_AUTHORIZATION_STRATEGY, $identityProviderAuthorizationStrategyPlugins);
    }

    /**
     * @param list<\Spryker\Zed\OauthBackendApiExtension\Dependency\Plugin\IdentityProviderClientStrategyPluginInterface> $identityProviderClientStrategyPlugins
     */
    public function haveIdentityProviderClientStrategyPlugins(array $identityProviderClientStrategyPlugins): void
    {
        $this->setDependency(OauthBackendApiDependencyProvider::PLUGINS_IDENTITY_PROVIDER_CLIENT_STRATEGY, $identityProviderClientStrategyPlugins);
    }

    /**
     * @param array<\Generated\Shared\Transfer\IdentityProviderTransfer> $identityProviderTransfers
     */
    public function createUserIdentityProviderPlugin(array $identityProviderTransfers): UserIdentityProviderPluginInterface
    {
        return new class ($identityProviderTransfers) implements UserIdentityProviderPluginInterface {
            /**
             * @param array<\Generated\Shared\Transfer\IdentityProviderTransfer> $identityProviderTransfers
             */
            public function __construct(protected array $identityProviderTransfers)
            {
            }

            /**
             * @return array<\Generated\Shared\Transfer\IdentityProviderTransfer>
             */
            public function getIdentityProviders(): array
            {
                return $this->identityProviderTransfers;
            }
        };
    }

    /**
     * The stub serves `$identityProvider` only, answers with `$authorizationUrl` and records every request it receives.
     *
     * @param \ArrayObject<int, \Generated\Shared\Transfer\IdentityProviderAuthorizationRequestTransfer> $receivedRequestTransfers
     */
    public function createIdentityProviderAuthorizationStrategyPlugin(
        string $identityProvider,
        ArrayObject $receivedRequestTransfers,
        string $authorizationUrl = self::TEST_AUTHORIZATION_URL,
        bool $isSuccessful = true
    ): IdentityProviderAuthorizationStrategyPluginInterface {
        return new class ($identityProvider, $receivedRequestTransfers, $authorizationUrl, $isSuccessful) implements IdentityProviderAuthorizationStrategyPluginInterface {
            /**
             * @param \ArrayObject<int, \Generated\Shared\Transfer\IdentityProviderAuthorizationRequestTransfer> $receivedRequestTransfers
             */
            public function __construct(
                protected string $identityProvider,
                protected ArrayObject $receivedRequestTransfers,
                protected string $authorizationUrl,
                protected bool $isSuccessful,
            ) {
            }

            public function isApplicable(
                IdentityProviderAuthorizationRequestTransfer $identityProviderAuthorizationRequestTransfer
            ): bool {
                return $identityProviderAuthorizationRequestTransfer->getIdentityProvider() === $this->identityProvider;
            }

            public function createAuthorizationRequest(
                IdentityProviderAuthorizationRequestTransfer $identityProviderAuthorizationRequestTransfer
            ): IdentityProviderAuthorizationResponseTransfer {
                $this->receivedRequestTransfers->append($identityProviderAuthorizationRequestTransfer);

                if (!$this->isSuccessful) {
                    return (new IdentityProviderAuthorizationResponseTransfer())->setIsSuccessful(false);
                }

                return (new IdentityProviderAuthorizationResponseTransfer())
                    ->setIsSuccessful(true)
                    ->setAuthorizationUrl(sprintf('%s?provider=%s', $this->authorizationUrl, $this->identityProvider))
                    ->setState(OauthBackendApiBusinessTester::TEST_STATE);
            }
        };
    }

    /**
     * The stub serves `$identityProvider` only, returns `$resourceOwnerTransfer` (no resource owner when it is null)
     * and records every request it receives.
     *
     * @param \ArrayObject<int, \Generated\Shared\Transfer\ResourceOwnerRequestTransfer> $receivedRequestTransfers
     */
    public function createIdentityProviderClientStrategyPlugin(
        string $identityProvider,
        ?ResourceOwnerTransfer $resourceOwnerTransfer,
        ArrayObject $receivedRequestTransfers
    ): IdentityProviderClientStrategyPluginInterface {
        return new class ($identityProvider, $resourceOwnerTransfer, $receivedRequestTransfers) implements IdentityProviderClientStrategyPluginInterface {
            /**
             * @param \ArrayObject<int, \Generated\Shared\Transfer\ResourceOwnerRequestTransfer> $receivedRequestTransfers
             */
            public function __construct(
                protected string $identityProvider,
                protected ?ResourceOwnerTransfer $resourceOwnerTransfer,
                protected ArrayObject $receivedRequestTransfers,
            ) {
            }

            public function isApplicable(ResourceOwnerRequestTransfer $resourceOwnerRequestTransfer): bool
            {
                return $resourceOwnerRequestTransfer->getProvider() === $this->identityProvider;
            }

            public function getResourceOwner(ResourceOwnerRequestTransfer $resourceOwnerRequestTransfer): ResourceOwnerResponseTransfer
            {
                $this->receivedRequestTransfers->append($resourceOwnerRequestTransfer);

                return (new ResourceOwnerResponseTransfer())
                    ->setIsSuccessful($this->resourceOwnerTransfer !== null)
                    ->setResourceOwner($this->resourceOwnerTransfer);
            }
        };
    }

    /**
     * @param list<string> $redirectUris
     */
    public function createIdentityProviderTransfer(string $name, array $redirectUris = [self::TEST_REDIRECT_URI]): IdentityProviderTransfer
    {
        return (new IdentityProviderTransfer())
            ->setName($name)
            ->setLinkText(sprintf('Sign in with %s', $name))
            ->setRedirectUris($redirectUris);
    }

    /**
     * The stub resolves every resource owner to `$userTransfer`, as `SecurityOauthUser` does for a linked identity.
     */
    public function createOauthUserResourceOwnerResolverPlugin(UserTransfer $userTransfer): OauthUserResourceOwnerResolverPluginInterface
    {
        return new class ($userTransfer) implements OauthUserResourceOwnerResolverPluginInterface {
            public function __construct(protected UserTransfer $userTransfer)
            {
            }

            public function isApplicable(OauthUserResolveRequestTransfer $oauthUserResolveRequestTransfer): bool
            {
                return true;
            }

            public function resolveUser(OauthUserResolveRequestTransfer $oauthUserResolveRequestTransfer): OauthUserResolveResponseTransfer
            {
                return (new OauthUserResolveResponseTransfer())
                    ->setIsSuccessful(true)
                    ->setUser($this->userTransfer);
            }
        };
    }

    /**
     * Stores the OAuth client that `RequestExecutor::expandOauthRequestTransfer()` picks when the request carries no client.
     */
    public function haveDefaultOauthClient(): void
    {
        $oauthConfig = new OauthConfig();
        $defaultClientConfigurations = array_values(array_filter(
            $oauthConfig->getClientConfiguration(),
            static fn (array $clientConfiguration): bool => $clientConfiguration['isDefault'] !== false,
        ));
        $clientIdentifier = $defaultClientConfigurations[0]['identifier'] ?? $oauthConfig->getClientId();
        $clientSecret = $defaultClientConfigurations[0]['secret'] ?? $oauthConfig->getClientSecret();

        SpyOauthClientQuery::create()
            ->filterByIdentifier($clientIdentifier)
            ->findOneOrCreate()
            ->setName('Backend API test client')
            ->setSecret(password_hash($clientSecret, PASSWORD_BCRYPT))
            ->setIsConfidential(true)
            ->save();
    }
}
