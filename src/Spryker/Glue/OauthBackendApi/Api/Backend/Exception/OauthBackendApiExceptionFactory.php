<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Glue\OauthBackendApi\Api\Backend\Exception;

use Spryker\ApiPlatform\Exception\GlueApiException;
use Spryker\Glue\OauthBackendApi\OauthBackendApiConfig;
use Symfony\Component\HttpFoundation\Response;

class OauthBackendApiExceptionFactory
{
    protected const string ERROR_MESSAGE_AUTHENTICATION_FAILED = 'Failed to authenticate user.';

    protected const string ERROR_MESSAGE_IDENTITY_PROVIDER_NOT_FOUND = 'Identity provider not found.';

    protected const string ERROR_MESSAGE_REDIRECT_URI_NOT_APPROVED = 'Redirect URI is not approved for this identity provider.';

    public function createAuthenticationFailedException(): GlueApiException
    {
        return new GlueApiException(
            Response::HTTP_UNAUTHORIZED,
            OauthBackendApiConfig::RESPONSE_CODE_IDENTITY_PROVIDER_AUTHENTICATION_FAILED,
            static::ERROR_MESSAGE_AUTHENTICATION_FAILED,
        );
    }

    public function createIdentityProviderNotFoundException(): GlueApiException
    {
        return new GlueApiException(
            Response::HTTP_NOT_FOUND,
            OauthBackendApiConfig::RESPONSE_CODE_IDENTITY_PROVIDER_NOT_FOUND,
            static::ERROR_MESSAGE_IDENTITY_PROVIDER_NOT_FOUND,
        );
    }

    public function createRedirectUriNotApprovedException(): GlueApiException
    {
        return new GlueApiException(
            Response::HTTP_UNPROCESSABLE_ENTITY,
            OauthBackendApiConfig::RESPONSE_CODE_REDIRECT_URI_NOT_APPROVED,
            static::ERROR_MESSAGE_REDIRECT_URI_NOT_APPROVED,
        );
    }
}
