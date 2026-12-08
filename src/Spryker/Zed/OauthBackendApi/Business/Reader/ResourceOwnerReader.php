<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\OauthBackendApi\Business\Reader;

use Generated\Shared\Transfer\ResourceOwnerRequestTransfer;
use Generated\Shared\Transfer\ResourceOwnerResponseTransfer;
use Spryker\Shared\Log\LoggerTrait;

class ResourceOwnerReader implements ResourceOwnerReaderInterface
{
    use LoggerTrait;

    protected const string LOG_MESSAGE_NO_STRATEGY_PLUGIN = 'Identity provider "%s" is enabled for the Backend API, but no client strategy plugin is applicable; the code is not exchanged.';

    /**
     * @param list<\Spryker\Zed\OauthBackendApiExtension\Dependency\Plugin\IdentityProviderClientStrategyPluginInterface> $identityProviderClientStrategyPlugins
     */
    public function __construct(protected array $identityProviderClientStrategyPlugins)
    {
    }

    public function getResourceOwner(ResourceOwnerRequestTransfer $resourceOwnerRequestTransfer): ResourceOwnerResponseTransfer
    {
        foreach ($this->identityProviderClientStrategyPlugins as $identityProviderClientStrategyPlugin) {
            if ($identityProviderClientStrategyPlugin->isApplicable($resourceOwnerRequestTransfer)) {
                return $identityProviderClientStrategyPlugin->getResourceOwner($resourceOwnerRequestTransfer);
            }
        }

        $this->getLogger()->error(sprintf(static::LOG_MESSAGE_NO_STRATEGY_PLUGIN, $resourceOwnerRequestTransfer->getProvider()));

        return (new ResourceOwnerResponseTransfer())->setIsSuccessful(false);
    }
}
