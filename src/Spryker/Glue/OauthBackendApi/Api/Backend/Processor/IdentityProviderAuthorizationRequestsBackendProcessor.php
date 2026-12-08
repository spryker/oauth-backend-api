<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Glue\OauthBackendApi\Api\Backend\Processor;

use Generated\Api\Backend\IdentityProviderAuthorizationRequestsBackendResource;
use Generated\Shared\Transfer\IdentityProviderAuthorizationRequestTransfer;
use Generated\Shared\Transfer\IdentityProviderAuthorizationResponseTransfer;
use Spryker\ApiPlatform\Exception\GlueApiException;
use Spryker\ApiPlatform\State\Processor\AbstractBackendProcessor;
use Spryker\Glue\OauthBackendApi\Api\Backend\Exception\OauthBackendApiExceptionFactory;
use Spryker\Glue\OauthBackendApi\OauthBackendApiConfig;
use Spryker\Shared\OauthBackendApi\OauthBackendApiConfig as SharedOauthBackendApiConfig;
use Spryker\Zed\OauthBackendApi\Business\OauthBackendApiFacadeInterface;

class IdentityProviderAuthorizationRequestsBackendProcessor extends AbstractBackendProcessor
{
    protected const string URI_VARIABLE_IDENTITY_PROVIDER = 'identityProvider';

    public function __construct(
        protected OauthBackendApiFacadeInterface $oauthBackendApiFacade,
        protected OauthBackendApiExceptionFactory $exceptionFactory,
    ) {
    }

    protected function processPost(mixed $data): mixed
    {
        return $this->createAuthorizationRequest($data);
    }

    protected function createAuthorizationRequest(
        IdentityProviderAuthorizationRequestsBackendResource $resource
    ): IdentityProviderAuthorizationRequestsBackendResource {
        $identityProviderAuthorizationResponseTransfer = $this->oauthBackendApiFacade->createIdentityProviderAuthorizationRequest(
            (new IdentityProviderAuthorizationRequestTransfer())
                ->setIdentityProvider((string)$this->getUriVariable(static::URI_VARIABLE_IDENTITY_PROVIDER))
                ->setRedirectUri($resource->redirectUri)
                ->setCodeChallenge($resource->codeChallenge),
        );

        if (!$identityProviderAuthorizationResponseTransfer->getIsSuccessful()) {
            throw $this->createAuthorizationRequestException($identityProviderAuthorizationResponseTransfer);
        }

        $resource->authorizationRequestId = OauthBackendApiConfig::RESOURCE_IDENTITY_PROVIDER_AUTHORIZATION_REQUESTS;
        $resource->authorizationUrl = $identityProviderAuthorizationResponseTransfer->getAuthorizationUrl();
        $resource->state = $identityProviderAuthorizationResponseTransfer->getState();

        return $resource;
    }

    protected function createAuthorizationRequestException(
        IdentityProviderAuthorizationResponseTransfer $identityProviderAuthorizationResponseTransfer
    ): GlueApiException {
        if ($identityProviderAuthorizationResponseTransfer->getErrorCode() === SharedOauthBackendApiConfig::ERROR_CODE_REDIRECT_URI_NOT_APPROVED) {
            return $this->exceptionFactory->createRedirectUriNotApprovedException();
        }

        return $this->exceptionFactory->createIdentityProviderNotFoundException();
    }
}
