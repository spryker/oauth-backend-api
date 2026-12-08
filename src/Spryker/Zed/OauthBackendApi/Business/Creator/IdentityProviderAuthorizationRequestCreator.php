<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\OauthBackendApi\Business\Creator;

use Generated\Shared\Transfer\IdentityProviderAuthorizationRequestTransfer;
use Generated\Shared\Transfer\IdentityProviderAuthorizationResponseTransfer;
use Spryker\Shared\Log\LoggerTrait;
use Spryker\Shared\OauthBackendApi\OauthBackendApiConfig;
use Spryker\Zed\OauthBackendApi\Business\Validator\IdentityProviderValidatorInterface;
use Spryker\Zed\OauthBackendApiExtension\Dependency\Plugin\IdentityProviderAuthorizationStrategyPluginInterface;

class IdentityProviderAuthorizationRequestCreator implements IdentityProviderAuthorizationRequestCreatorInterface
{
    use LoggerTrait;

    protected const string LOG_MESSAGE_NO_STRATEGY_PLUGIN = 'Identity provider "%s" is enabled for the Backend API, but no authorization strategy plugin is applicable; it is not used.';

    /**
     * @param list<\Spryker\Zed\OauthBackendApiExtension\Dependency\Plugin\IdentityProviderAuthorizationStrategyPluginInterface> $identityProviderAuthorizationStrategyPlugins
     */
    public function __construct(
        protected IdentityProviderValidatorInterface $identityProviderValidator,
        protected array $identityProviderAuthorizationStrategyPlugins,
    ) {
    }

    public function createAuthorizationRequest(
        IdentityProviderAuthorizationRequestTransfer $identityProviderAuthorizationRequestTransfer
    ): IdentityProviderAuthorizationResponseTransfer {
        $errorCode = $this->identityProviderValidator->findErrorCode(
            $identityProviderAuthorizationRequestTransfer->getIdentityProviderOrFail(),
            $identityProviderAuthorizationRequestTransfer->getRedirectUriOrFail(),
        );

        if ($errorCode !== null) {
            return $this->createErrorResponse($errorCode);
        }

        $identityProviderAuthorizationStrategyPlugin = $this->findApplicableStrategyPlugin($identityProviderAuthorizationRequestTransfer);

        if ($identityProviderAuthorizationStrategyPlugin === null) {
            $this->getLogger()->error(sprintf(static::LOG_MESSAGE_NO_STRATEGY_PLUGIN, $identityProviderAuthorizationRequestTransfer->getIdentityProviderOrFail()));

            return $this->createErrorResponse(OauthBackendApiConfig::ERROR_CODE_IDENTITY_PROVIDER_NOT_FOUND);
        }

        $identityProviderAuthorizationResponseTransfer = $identityProviderAuthorizationStrategyPlugin->createAuthorizationRequest($identityProviderAuthorizationRequestTransfer);

        if (!$identityProviderAuthorizationResponseTransfer->getIsSuccessful()) {
            return $this->createErrorResponse(OauthBackendApiConfig::ERROR_CODE_IDENTITY_PROVIDER_NOT_FOUND);
        }

        return $identityProviderAuthorizationResponseTransfer;
    }

    protected function findApplicableStrategyPlugin(
        IdentityProviderAuthorizationRequestTransfer $identityProviderAuthorizationRequestTransfer
    ): ?IdentityProviderAuthorizationStrategyPluginInterface {
        foreach ($this->identityProviderAuthorizationStrategyPlugins as $identityProviderAuthorizationStrategyPlugin) {
            if ($identityProviderAuthorizationStrategyPlugin->isApplicable($identityProviderAuthorizationRequestTransfer)) {
                return $identityProviderAuthorizationStrategyPlugin;
            }
        }

        return null;
    }

    protected function createErrorResponse(string $errorCode): IdentityProviderAuthorizationResponseTransfer
    {
        return (new IdentityProviderAuthorizationResponseTransfer())
            ->setIsSuccessful(false)
            ->setErrorCode($errorCode);
    }
}
