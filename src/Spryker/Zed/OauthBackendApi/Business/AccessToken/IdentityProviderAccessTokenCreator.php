<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\OauthBackendApi\Business\AccessToken;

use Generated\Shared\Transfer\GlueAuthenticationRequestContextTransfer;
use Generated\Shared\Transfer\GlueAuthenticationRequestTransfer;
use Generated\Shared\Transfer\IdentityProviderAccessTokenRequestTransfer;
use Generated\Shared\Transfer\IdentityProviderAccessTokenResponseTransfer;
use Generated\Shared\Transfer\OauthRequestTransfer;
use Generated\Shared\Transfer\OauthResponseTransfer;
use Spryker\Shared\Log\LoggerTrait;
use Spryker\Shared\OauthBackendApi\OauthBackendApiConfig as SharedOauthBackendApiConfig;
use Spryker\Zed\Authentication\Business\AuthenticationFacadeInterface;
use Spryker\Zed\OauthBackendApi\Business\Validator\IdentityProviderValidatorInterface;
use Spryker\Zed\OauthBackendApi\OauthBackendApiConfig;

class IdentityProviderAccessTokenCreator implements IdentityProviderAccessTokenCreatorInterface
{
    use LoggerTrait;

    protected const string LOG_MESSAGE_AUTHENTICATION_FAILED = 'The Backend API sign-in with identity provider "%s" failed with the OAuth error "%s": %s';

    protected const string LOG_MESSAGE_NO_OAUTH_RESPONSE = 'The Backend API sign-in with identity provider "%s" returned no OAuth response.';

    public function __construct(
        protected IdentityProviderValidatorInterface $identityProviderValidator,
        protected AuthenticationFacadeInterface $authenticationFacade,
    ) {
    }

    public function createAccessToken(
        IdentityProviderAccessTokenRequestTransfer $identityProviderAccessTokenRequestTransfer
    ): IdentityProviderAccessTokenResponseTransfer {
        $errorCode = $this->identityProviderValidator->findErrorCode(
            $identityProviderAccessTokenRequestTransfer->getIdentityProviderOrFail(),
            $identityProviderAccessTokenRequestTransfer->getRedirectUriOrFail(),
        );

        if ($errorCode !== null) {
            return $this->createErrorResponse($errorCode);
        }

        $oauthResponseTransfer = $this->authenticationFacade
            ->authenticate($this->createGlueAuthenticationRequestTransfer($identityProviderAccessTokenRequestTransfer))
            ->getOauthResponse();

        if ($oauthResponseTransfer === null) {
            $this->getLogger()->error(sprintf(static::LOG_MESSAGE_NO_OAUTH_RESPONSE, $identityProviderAccessTokenRequestTransfer->getIdentityProviderOrFail()));

            return $this->createErrorResponse(SharedOauthBackendApiConfig::ERROR_CODE_AUTHENTICATION_FAILED);
        }

        if (!$oauthResponseTransfer->getIsValid()) {
            $this->logAuthenticationFailure($identityProviderAccessTokenRequestTransfer->getIdentityProviderOrFail(), $oauthResponseTransfer);

            return $this->createErrorResponse(SharedOauthBackendApiConfig::ERROR_CODE_AUTHENTICATION_FAILED);
        }

        return (new IdentityProviderAccessTokenResponseTransfer())
            ->setIsSuccessful(true)
            ->setOauthResponse($oauthResponseTransfer);
    }

    protected function createGlueAuthenticationRequestTransfer(
        IdentityProviderAccessTokenRequestTransfer $identityProviderAccessTokenRequestTransfer
    ): GlueAuthenticationRequestTransfer {
        $oauthRequestTransfer = (new OauthRequestTransfer())
            ->setGrantType(OauthBackendApiConfig::GRANT_TYPE_IDENTITY_PROVIDER)
            ->setIdentityProvider($identityProviderAccessTokenRequestTransfer->getIdentityProviderOrFail())
            ->setCode($identityProviderAccessTokenRequestTransfer->getCode())
            ->setCodeVerifier($identityProviderAccessTokenRequestTransfer->getCodeVerifier())
            ->setIdentityProviderRedirectUri($identityProviderAccessTokenRequestTransfer->getRedirectUriOrFail());

        return (new GlueAuthenticationRequestTransfer())
            ->setOauthRequest($oauthRequestTransfer)
            ->setRequestContext(
                (new GlueAuthenticationRequestContextTransfer())->setRequestApplication(OauthBackendApiConfig::GLUE_BACKEND_API_APPLICATION),
            );
    }

    protected function logAuthenticationFailure(string $identityProvider, OauthResponseTransfer $oauthResponseTransfer): void
    {
        $this->getLogger()->warning(sprintf(
            static::LOG_MESSAGE_AUTHENTICATION_FAILED,
            $identityProvider,
            (string)$oauthResponseTransfer->getError()?->getErrorType(),
            (string)$oauthResponseTransfer->getError()?->getMessage(),
        ));
    }

    protected function createErrorResponse(string $errorCode): IdentityProviderAccessTokenResponseTransfer
    {
        return (new IdentityProviderAccessTokenResponseTransfer())
            ->setIsSuccessful(false)
            ->setErrorCode($errorCode);
    }
}
