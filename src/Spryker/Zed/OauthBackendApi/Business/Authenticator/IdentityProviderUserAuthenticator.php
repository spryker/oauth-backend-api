<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\OauthBackendApi\Business\Authenticator;

use Generated\Shared\Transfer\OauthIdentityProviderAuthenticationRequestTransfer;
use Generated\Shared\Transfer\OauthIdentityProviderAuthenticationResponseTransfer;
use Generated\Shared\Transfer\ResourceOwnerRequestTransfer;
use Spryker\Shared\Log\LoggerTrait;
use Spryker\Zed\OauthBackendApi\Business\Reader\ResourceOwnerReaderInterface;
use Spryker\Zed\OauthBackendApi\Business\Validator\IdentityProviderValidatorInterface;
use Spryker\Zed\OauthBackendApi\OauthBackendApiConfig;

class IdentityProviderUserAuthenticator implements IdentityProviderUserAuthenticatorInterface
{
    use LoggerTrait;

    public function __construct(
        protected IdentityProviderValidatorInterface $identityProviderValidator,
        protected ResourceOwnerReaderInterface $resourceOwnerReader,
    ) {
    }

    public function isApplicable(
        OauthIdentityProviderAuthenticationRequestTransfer $oauthIdentityProviderAuthenticationRequestTransfer
    ): bool {
        return $oauthIdentityProviderAuthenticationRequestTransfer->getRequestApplication() === OauthBackendApiConfig::GLUE_BACKEND_API_APPLICATION;
    }

    public function authenticate(
        OauthIdentityProviderAuthenticationRequestTransfer $oauthIdentityProviderAuthenticationRequestTransfer
    ): OauthIdentityProviderAuthenticationResponseTransfer {
        $oauthIdentityProviderAuthenticationResponseTransfer = (new OauthIdentityProviderAuthenticationResponseTransfer())->setIsSuccessful(false);
        $identityProvider = $oauthIdentityProviderAuthenticationRequestTransfer->getIdentityProviderOrFail();

        $errorCode = $this->identityProviderValidator->findErrorCode(
            $identityProvider,
            $oauthIdentityProviderAuthenticationRequestTransfer->getRedirectUriOrFail(),
        );

        if ($errorCode !== null) {
            $this->getLogger()->warning(sprintf('The Backend API sign-in with identity provider "%s" was rejected: %s.', $identityProvider, $errorCode));

            return $oauthIdentityProviderAuthenticationResponseTransfer;
        }

        $resourceOwnerResponseTransfer = $this->resourceOwnerReader->getResourceOwner(
            $this->createResourceOwnerRequestTransfer($oauthIdentityProviderAuthenticationRequestTransfer),
        );
        $resourceOwnerTransfer = $resourceOwnerResponseTransfer->getResourceOwner();

        if (!$resourceOwnerResponseTransfer->getIsSuccessful() || $resourceOwnerTransfer === null) {
            $this->getLogger()->warning(sprintf('Identity provider "%s" proved no resource owner for the Backend API.', $identityProvider));

            return $oauthIdentityProviderAuthenticationResponseTransfer;
        }

        return $oauthIdentityProviderAuthenticationResponseTransfer
            ->setIsSuccessful(true)
            ->setResourceOwner($resourceOwnerTransfer);
    }

    protected function createResourceOwnerRequestTransfer(
        OauthIdentityProviderAuthenticationRequestTransfer $oauthIdentityProviderAuthenticationRequestTransfer
    ): ResourceOwnerRequestTransfer {
        return (new ResourceOwnerRequestTransfer())
            ->setProvider($oauthIdentityProviderAuthenticationRequestTransfer->getIdentityProviderOrFail())
            ->setCode($oauthIdentityProviderAuthenticationRequestTransfer->getCodeOrFail())
            ->setCodeVerifier($oauthIdentityProviderAuthenticationRequestTransfer->getCodeVerifierOrFail())
            ->setRedirectUri($oauthIdentityProviderAuthenticationRequestTransfer->getRedirectUriOrFail());
    }
}
