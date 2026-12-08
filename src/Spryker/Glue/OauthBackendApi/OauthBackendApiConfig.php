<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Glue\OauthBackendApi;

use Spryker\Glue\Kernel\AbstractBundleConfig;

class OauthBackendApiConfig extends AbstractBundleConfig
{
    /**
     * @api
     *
     * @uses \Spryker\Glue\GlueApplication\Rest\RequestConstantsInterface::HEADER_AUTHORIZATION
     *
     * @var string
     */
    public const HEADER_AUTHORIZATION = 'authorization';

    /**
     * @api
     *
     * @deprecated Will be removed in next major.
     *
     * @uses \Spryker\Glue\GlueApplication\Rest\RequestConstantsInterface::ATTRIBUTE_IS_PROTECTED
     *
     * @var string
     */
    public const REQUEST_ATTRIBUTE_IS_PROTECTED = 'is-protected';

    /**
     * @api
     *
     * @var string
     */
    public const RESPONSE_DETAIL_MISSING_ACCESS_TOKEN = 'Missing access token.';

    /**
     * @api
     *
     * @var string
     */
    public const RESPONSE_DETAIL_INVALID_ACCESS_TOKEN = 'Invalid access token.';

    /**
     * @api
     *
     * @var string
     */
    public const RESPONSE_CODE_ACCESS_CODE_INVALID = '001';

    /**
     * @api
     *
     * @var string
     */
    public const RESPONSE_CODE_FORBIDDEN = '002';

    /**
     * @api
     *
     * @var string
     */
    public const RESOURCE_TOKEN = 'token';

    /**
     * Specification:
     * - Error code returned when the authorization code of an identity provider did not produce a user token.
     *
     * @api
     */
    public const string RESPONSE_CODE_IDENTITY_PROVIDER_AUTHENTICATION_FAILED = '003';

    /**
     * Specification:
     * - Error code returned when the identity provider is not enabled for the Backend API.
     *
     * @api
     */
    public const string RESPONSE_CODE_IDENTITY_PROVIDER_NOT_FOUND = '006';

    /**
     * Specification:
     * - Error code returned when the redirect URI is not an approved redirect URI of the identity provider.
     *
     * @api
     */
    public const string RESPONSE_CODE_REDIRECT_URI_NOT_APPROVED = '007';

    /**
     * Specification:
     * - Resource type of the authorization request of an external identity provider; also its synthetic identifier.
     *
     * @api
     */
    public const string RESOURCE_IDENTITY_PROVIDER_AUTHORIZATION_REQUESTS = 'identity-provider-authorization-requests';

    /**
     * Specification:
     * - Returns if conventional response code for OAuth flow is enabled.
     * - If True - forces returning 200 OK.
     * - If False - forces returning 201 CREATED.
     *
     * @api
     *
     * @deprecated Will be removed in next major. Becomes default behavior.
     */
    public function isConventionalResponseCodeEnabled(): bool
    {
        return false;
    }
}
