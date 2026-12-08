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

interface OauthBackendApiFacadeInterface
{
    /**
     * Specification:
     * - Used by the Glue Backend API for the sign-in through an external identity provider.
     * - Returns the identity providers of all `UserIdentityProviderPluginInterface` plugins, in plugin order.
     * - Filters by `IdentityProviderCriteriaTransfer.identityProviderConditions.names` when names are set.
     *
     * @api
     */
    public function getIdentityProviderCollection(
        IdentityProviderCriteriaTransfer $identityProviderCriteriaTransfer
    ): IdentityProviderCollectionTransfer;

    /**
     * Specification:
     * - Used by the Glue Backend API for the sign-in through an external identity provider.
     * - Requires `IdentityProviderAuthorizationRequestTransfer.identityProvider`, `.redirectUri` and `.codeChallenge`.
     * - Returns `isSuccessful=false` with `errorCode` {@link \Spryker\Shared\OauthBackendApi\OauthBackendApiConfig::ERROR_CODE_IDENTITY_PROVIDER_NOT_FOUND}
     *   when no `UserIdentityProviderPluginInterface` plugin lists the identity provider, no
     *   `IdentityProviderAuthorizationStrategyPluginInterface` plugin is applicable, or the applicable plugin cannot build the URL.
     * - Returns `isSuccessful=false` with `errorCode` {@link \Spryker\Shared\OauthBackendApi\OauthBackendApiConfig::ERROR_CODE_REDIRECT_URI_NOT_APPROVED}
     *   when `redirectUri` is not exactly one of the approved redirect URIs of the identity provider.
     * - Otherwise returns the authorization URL and the state built by the first applicable authorization strategy plugin.
     *
     * @api
     */
    public function createIdentityProviderAuthorizationRequest(
        IdentityProviderAuthorizationRequestTransfer $identityProviderAuthorizationRequestTransfer
    ): IdentityProviderAuthorizationResponseTransfer;

    /**
     * Specification:
     * - Used by the Glue Backend API for the sign-in through an external identity provider.
     * - Requires `IdentityProviderAccessTokenRequestTransfer.identityProvider` and `.redirectUri`.
     * - Returns `isSuccessful=false` with the `errorCode` of {@link createIdentityProviderAuthorizationRequest()} when the identity provider is not listed
     *   or the redirect URI is not approved; then no code is exchanged.
     * - Otherwise requests a token with the `identity_provider` grant type for the Backend API application through
     *   `AuthenticationFacade::authenticate()`, as `POST /token` does. The grant exchanges the code through the first applicable
     *   `IdentityProviderClientStrategyPluginInterface` plugin and issues a token for the user its user provider resolves.
     * - The token has the same subject and scopes as a `password` token of the user, and no refresh token.
     * - Returns `isSuccessful=false` with `errorCode` {@link \Spryker\Shared\OauthBackendApi\OauthBackendApiConfig::ERROR_CODE_AUTHENTICATION_FAILED}
     *   when no token was issued.
     *
     * @api
     */
    public function createIdentityProviderAccessToken(
        IdentityProviderAccessTokenRequestTransfer $identityProviderAccessTokenRequestTransfer
    ): IdentityProviderAccessTokenResponseTransfer;
}
