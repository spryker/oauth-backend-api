<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Glue\OauthBackendApi\Api\Backend\Processor;

use Generated\Api\Backend\IdentityProviderAccessTokensBackendResource;
use Generated\Shared\Transfer\IdentityProviderAccessTokenRequestTransfer;
use Generated\Shared\Transfer\IdentityProviderAccessTokenResponseTransfer;
use Spryker\ApiPlatform\Exception\GlueApiException;
use Spryker\ApiPlatform\State\Processor\AbstractBackendProcessor;
use Spryker\Glue\OauthBackendApi\Api\Backend\Exception\OauthBackendApiExceptionFactory;
use Spryker\Glue\OauthBackendApi\Api\Backend\Logger\IdentityProviderAuditLoggerInterface;
use Spryker\Shared\OauthBackendApi\OauthBackendApiConfig as SharedOauthBackendApiConfig;
use Spryker\Zed\OauthBackendApi\Business\OauthBackendApiFacadeInterface;

class IdentityProviderAccessTokensBackendProcessor extends AbstractBackendProcessor
{
    protected const string URI_VARIABLE_IDENTITY_PROVIDER = 'identityProvider';

    public function __construct(
        protected OauthBackendApiFacadeInterface $oauthBackendApiFacade,
        protected IdentityProviderAuditLoggerInterface $identityProviderAuditLogger,
        protected OauthBackendApiExceptionFactory $exceptionFactory,
    ) {
    }

    protected function processPost(mixed $data): mixed
    {
        return $this->createAccessToken($data);
    }

    protected function createAccessToken(IdentityProviderAccessTokensBackendResource $resource): IdentityProviderAccessTokensBackendResource
    {
        $identityProvider = (string)$this->getUriVariable(static::URI_VARIABLE_IDENTITY_PROVIDER);
        $identityProviderAccessTokenResponseTransfer = $this->oauthBackendApiFacade->createIdentityProviderAccessToken(
            (new IdentityProviderAccessTokenRequestTransfer())
                ->setIdentityProvider($identityProvider)
                ->setCode($resource->code)
                ->setCodeVerifier($resource->codeVerifier)
                ->setRedirectUri($resource->redirectUri),
        );
        $oauthResponseTransfer = $identityProviderAccessTokenResponseTransfer->getOauthResponse();

        if (!$identityProviderAccessTokenResponseTransfer->getIsSuccessful() || $oauthResponseTransfer === null) {
            $this->identityProviderAuditLogger->addFailedLoginAuditLog($identityProvider);

            throw $this->createAccessTokenException($identityProviderAccessTokenResponseTransfer);
        }

        $this->identityProviderAuditLogger->addSuccessfulLoginAuditLog($identityProvider);

        $resource->accessToken = $oauthResponseTransfer->getAccessToken();
        $resource->tokenType = $oauthResponseTransfer->getTokenType();
        $resource->expiresIn = $oauthResponseTransfer->getExpiresIn();

        return $resource;
    }

    protected function createAccessTokenException(
        IdentityProviderAccessTokenResponseTransfer $identityProviderAccessTokenResponseTransfer
    ): GlueApiException {
        $errorCode = $identityProviderAccessTokenResponseTransfer->getErrorCode();

        if ($errorCode === SharedOauthBackendApiConfig::ERROR_CODE_IDENTITY_PROVIDER_NOT_FOUND) {
            return $this->exceptionFactory->createIdentityProviderNotFoundException();
        }

        if ($errorCode === SharedOauthBackendApiConfig::ERROR_CODE_REDIRECT_URI_NOT_APPROVED) {
            return $this->exceptionFactory->createRedirectUriNotApprovedException();
        }

        return $this->exceptionFactory->createAuthenticationFailedException();
    }
}
