<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\OauthBackendApi\Business;

use Generated\Shared\Transfer\IdentityProviderAccessTokenRequestTransfer;
use Generated\Shared\Transfer\IdentityProviderAccessTokenResponseTransfer;
use Generated\Shared\Transfer\IdentityProviderAuthorizationRequestTransfer;
use Generated\Shared\Transfer\IdentityProviderAuthorizationResponseTransfer;
use Generated\Shared\Transfer\IdentityProviderCollectionTransfer;
use Generated\Shared\Transfer\IdentityProviderCriteriaTransfer;
use Spryker\Zed\Kernel\Business\AbstractFacade;

/**
 * @method \Spryker\Zed\OauthBackendApi\Business\OauthBackendApiBusinessFactory getFactory()
 */
class OauthBackendApiFacade extends AbstractFacade implements OauthBackendApiFacadeInterface
{
    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function getIdentityProviderCollection(
        IdentityProviderCriteriaTransfer $identityProviderCriteriaTransfer
    ): IdentityProviderCollectionTransfer {
        return $this->getFactory()
            ->createIdentityProviderReader()
            ->getIdentityProviderCollection($identityProviderCriteriaTransfer);
    }

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function createIdentityProviderAuthorizationRequest(
        IdentityProviderAuthorizationRequestTransfer $identityProviderAuthorizationRequestTransfer
    ): IdentityProviderAuthorizationResponseTransfer {
        return $this->getFactory()
            ->createIdentityProviderAuthorizationRequestCreator()
            ->createAuthorizationRequest($identityProviderAuthorizationRequestTransfer);
    }

    /**
     * {@inheritDoc}
     *
     * @api
     */
    public function createIdentityProviderAccessToken(
        IdentityProviderAccessTokenRequestTransfer $identityProviderAccessTokenRequestTransfer
    ): IdentityProviderAccessTokenResponseTransfer {
        return $this->getFactory()
            ->createIdentityProviderAccessTokenCreator()
            ->createAccessToken($identityProviderAccessTokenRequestTransfer);
    }
}
