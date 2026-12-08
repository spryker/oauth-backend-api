<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\OauthBackendApi\Business;

use Spryker\Zed\Authentication\Business\AuthenticationFacadeInterface;
use Spryker\Zed\Kernel\Business\AbstractBusinessFactory;
use Spryker\Zed\OauthBackendApi\Business\AccessToken\IdentityProviderAccessTokenCreator;
use Spryker\Zed\OauthBackendApi\Business\AccessToken\IdentityProviderAccessTokenCreatorInterface;
use Spryker\Zed\OauthBackendApi\Business\Authenticator\IdentityProviderUserAuthenticator;
use Spryker\Zed\OauthBackendApi\Business\Authenticator\IdentityProviderUserAuthenticatorInterface;
use Spryker\Zed\OauthBackendApi\Business\Creator\IdentityProviderAuthorizationRequestCreator;
use Spryker\Zed\OauthBackendApi\Business\Creator\IdentityProviderAuthorizationRequestCreatorInterface;
use Spryker\Zed\OauthBackendApi\Business\Reader\IdentityProviderReader;
use Spryker\Zed\OauthBackendApi\Business\Reader\IdentityProviderReaderInterface;
use Spryker\Zed\OauthBackendApi\Business\Reader\ResourceOwnerReader;
use Spryker\Zed\OauthBackendApi\Business\Reader\ResourceOwnerReaderInterface;
use Spryker\Zed\OauthBackendApi\Business\Validator\IdentityProviderValidator;
use Spryker\Zed\OauthBackendApi\Business\Validator\IdentityProviderValidatorInterface;
use Spryker\Zed\OauthBackendApi\OauthBackendApiDependencyProvider;

/**
 * @method \Spryker\Zed\OauthBackendApi\OauthBackendApiConfig getConfig()
 */
class OauthBackendApiBusinessFactory extends AbstractBusinessFactory
{
    public function createIdentityProviderReader(): IdentityProviderReaderInterface
    {
        return new IdentityProviderReader($this->getUserIdentityProviderPlugins());
    }

    public function createIdentityProviderValidator(): IdentityProviderValidatorInterface
    {
        return new IdentityProviderValidator($this->createIdentityProviderReader());
    }

    public function createIdentityProviderAuthorizationRequestCreator(): IdentityProviderAuthorizationRequestCreatorInterface
    {
        return new IdentityProviderAuthorizationRequestCreator(
            $this->createIdentityProviderValidator(),
            $this->getIdentityProviderAuthorizationStrategyPlugins(),
        );
    }

    public function createResourceOwnerReader(): ResourceOwnerReaderInterface
    {
        return new ResourceOwnerReader($this->getIdentityProviderClientStrategyPlugins());
    }

    public function createIdentityProviderUserAuthenticator(): IdentityProviderUserAuthenticatorInterface
    {
        return new IdentityProviderUserAuthenticator(
            $this->createIdentityProviderValidator(),
            $this->createResourceOwnerReader(),
        );
    }

    public function createIdentityProviderAccessTokenCreator(): IdentityProviderAccessTokenCreatorInterface
    {
        return new IdentityProviderAccessTokenCreator(
            $this->createIdentityProviderValidator(),
            $this->getAuthenticationFacade(),
        );
    }

    public function getAuthenticationFacade(): AuthenticationFacadeInterface
    {
        return $this->getProvidedDependency(OauthBackendApiDependencyProvider::FACADE_AUTHENTICATION);
    }

    /**
     * @return list<\Spryker\Zed\OauthBackendApiExtension\Dependency\Plugin\UserIdentityProviderPluginInterface>
     */
    public function getUserIdentityProviderPlugins(): array
    {
        return $this->getProvidedDependency(OauthBackendApiDependencyProvider::PLUGINS_USER_IDENTITY_PROVIDER);
    }

    /**
     * @return list<\Spryker\Zed\OauthBackendApiExtension\Dependency\Plugin\IdentityProviderAuthorizationStrategyPluginInterface>
     */
    public function getIdentityProviderAuthorizationStrategyPlugins(): array
    {
        return $this->getProvidedDependency(OauthBackendApiDependencyProvider::PLUGINS_IDENTITY_PROVIDER_AUTHORIZATION_STRATEGY);
    }

    /**
     * @return list<\Spryker\Zed\OauthBackendApiExtension\Dependency\Plugin\IdentityProviderClientStrategyPluginInterface>
     */
    public function getIdentityProviderClientStrategyPlugins(): array
    {
        return $this->getProvidedDependency(OauthBackendApiDependencyProvider::PLUGINS_IDENTITY_PROVIDER_CLIENT_STRATEGY);
    }
}
