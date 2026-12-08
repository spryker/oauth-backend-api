<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\OauthBackendApi\Business\Reader;

use Generated\Shared\Transfer\IdentityProviderCollectionTransfer;
use Generated\Shared\Transfer\IdentityProviderCriteriaTransfer;
use Generated\Shared\Transfer\IdentityProviderTransfer;

class IdentityProviderReader implements IdentityProviderReaderInterface
{
    /**
     * @param list<\Spryker\Zed\OauthBackendApiExtension\Dependency\Plugin\UserIdentityProviderPluginInterface> $userIdentityProviderPlugins
     */
    public function __construct(protected array $userIdentityProviderPlugins)
    {
    }

    public function getIdentityProviderCollection(
        IdentityProviderCriteriaTransfer $identityProviderCriteriaTransfer
    ): IdentityProviderCollectionTransfer {
        $names = $identityProviderCriteriaTransfer->getIdentityProviderConditions()?->getNames() ?? [];
        $identityProviderCollectionTransfer = new IdentityProviderCollectionTransfer();

        foreach ($this->getIdentityProviders() as $identityProviderTransfer) {
            if ($names !== [] && !in_array($identityProviderTransfer->getName(), $names, true)) {
                continue;
            }

            $identityProviderCollectionTransfer->addIdentityProvider($identityProviderTransfer);
        }

        return $identityProviderCollectionTransfer;
    }

    public function findIdentityProvider(string $identityProvider): ?IdentityProviderTransfer
    {
        foreach ($this->getIdentityProviders() as $identityProviderTransfer) {
            if ($identityProviderTransfer->getName() === $identityProvider) {
                return $identityProviderTransfer;
            }
        }

        return null;
    }

    /**
     * @return list<\Generated\Shared\Transfer\IdentityProviderTransfer>
     */
    protected function getIdentityProviders(): array
    {
        $identityProviderTransfers = [];

        foreach ($this->userIdentityProviderPlugins as $userIdentityProviderPlugin) {
            array_push($identityProviderTransfers, ...array_values($userIdentityProviderPlugin->getIdentityProviders()));
        }

        return $identityProviderTransfers;
    }
}
