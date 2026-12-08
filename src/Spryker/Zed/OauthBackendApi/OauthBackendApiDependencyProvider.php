<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\OauthBackendApi;

use Spryker\Zed\Kernel\AbstractBundleDependencyProvider;
use Spryker\Zed\Kernel\Container;

/**
 * @method \Spryker\Zed\OauthBackendApi\OauthBackendApiConfig getConfig()
 */
class OauthBackendApiDependencyProvider extends AbstractBundleDependencyProvider
{
    public const string PLUGINS_USER_IDENTITY_PROVIDER = 'PLUGINS_USER_IDENTITY_PROVIDER';

    public const string PLUGINS_IDENTITY_PROVIDER_AUTHORIZATION_STRATEGY = 'PLUGINS_IDENTITY_PROVIDER_AUTHORIZATION_STRATEGY';

    public const string PLUGINS_IDENTITY_PROVIDER_CLIENT_STRATEGY = 'PLUGINS_IDENTITY_PROVIDER_CLIENT_STRATEGY';

    public const string FACADE_AUTHENTICATION = 'FACADE_AUTHENTICATION';

    public function provideBusinessLayerDependencies(Container $container): Container
    {
        $container = parent::provideBusinessLayerDependencies($container);
        $container = $this->addUserIdentityProviderPlugins($container);
        $container = $this->addIdentityProviderAuthorizationStrategyPlugins($container);
        $container = $this->addIdentityProviderClientStrategyPlugins($container);
        $container = $this->addAuthenticationFacade($container);

        return $container;
    }

    protected function addAuthenticationFacade(Container $container): Container
    {
        $container->set(static::FACADE_AUTHENTICATION, function (Container $container) {
            return $container->getLocator()->authentication()->facade();
        });

        return $container;
    }

    protected function addUserIdentityProviderPlugins(Container $container): Container
    {
        $container->set(static::PLUGINS_USER_IDENTITY_PROVIDER, function () {
            return $this->getUserIdentityProviderPlugins();
        });

        return $container;
    }

    protected function addIdentityProviderAuthorizationStrategyPlugins(Container $container): Container
    {
        $container->set(static::PLUGINS_IDENTITY_PROVIDER_AUTHORIZATION_STRATEGY, function () {
            return $this->getIdentityProviderAuthorizationStrategyPlugins();
        });

        return $container;
    }

    protected function addIdentityProviderClientStrategyPlugins(Container $container): Container
    {
        $container->set(static::PLUGINS_IDENTITY_PROVIDER_CLIENT_STRATEGY, function () {
            return $this->getIdentityProviderClientStrategyPlugins();
        });

        return $container;
    }

    /**
     * @api
     *
     * @return list<\Spryker\Zed\OauthBackendApiExtension\Dependency\Plugin\UserIdentityProviderPluginInterface>
     */
    protected function getUserIdentityProviderPlugins(): array
    {
        return [];
    }

    /**
     * @api
     *
     * @return list<\Spryker\Zed\OauthBackendApiExtension\Dependency\Plugin\IdentityProviderAuthorizationStrategyPluginInterface>
     */
    protected function getIdentityProviderAuthorizationStrategyPlugins(): array
    {
        return [];
    }

    /**
     * @api
     *
     * @return list<\Spryker\Zed\OauthBackendApiExtension\Dependency\Plugin\IdentityProviderClientStrategyPluginInterface>
     */
    protected function getIdentityProviderClientStrategyPlugins(): array
    {
        return [];
    }
}
