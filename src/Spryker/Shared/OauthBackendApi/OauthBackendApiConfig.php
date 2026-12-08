<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Shared\OauthBackendApi;

use Spryker\Shared\Kernel\AbstractSharedConfig;

class OauthBackendApiConfig extends AbstractSharedConfig
{
    /**
     * Specification:
     * - Error code of a Backend API sign-in request for an identity provider that is not enabled for the Backend API.
     *
     * @api
     */
    public const string ERROR_CODE_IDENTITY_PROVIDER_NOT_FOUND = 'identity_provider_not_found';

    /**
     * Specification:
     * - Error code of a Backend API sign-in request whose redirect URI is not an approved redirect URI of the identity provider.
     *
     * @api
     */
    public const string ERROR_CODE_REDIRECT_URI_NOT_APPROVED = 'redirect_uri_not_approved';

    /**
     * Specification:
     * - Error code of a Backend API sign-in request whose authorization code did not produce a user token.
     *
     * @api
     */
    public const string ERROR_CODE_AUTHENTICATION_FAILED = 'authentication_failed';
}
