<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Glue\OauthBackendApi\Api\Backend\Provider;

use Generated\Api\Backend\IdentityProvidersBackendResource;
use Generated\Shared\Transfer\IdentityProviderConditionsTransfer;
use Generated\Shared\Transfer\IdentityProviderCriteriaTransfer;
use Generated\Shared\Transfer\IdentityProviderTransfer;
use Spryker\ApiPlatform\State\Provider\AbstractBackendProvider;
use Spryker\Glue\OauthBackendApi\Api\Backend\Exception\OauthBackendApiExceptionFactory;
use Spryker\Service\Serializer\SerializerServiceInterface;
use Spryker\Zed\OauthBackendApi\Business\OauthBackendApiFacadeInterface;

class IdentityProvidersBackendProvider extends AbstractBackendProvider
{
    protected const string URI_VARIABLE_IDENTITY_PROVIDER = 'identityProvider';

    public function __construct(
        protected OauthBackendApiFacadeInterface $oauthBackendApiFacade,
        protected SerializerServiceInterface $serializer,
        protected OauthBackendApiExceptionFactory $exceptionFactory,
    ) {
    }

    protected function provideItem(): ?object
    {
        $identityProvider = (string)$this->getUriVariable(static::URI_VARIABLE_IDENTITY_PROVIDER);
        $identityProviderCriteriaTransfer = (new IdentityProviderCriteriaTransfer())->setIdentityProviderConditions(
            (new IdentityProviderConditionsTransfer())->addName($identityProvider),
        );

        foreach ($this->oauthBackendApiFacade->getIdentityProviderCollection($identityProviderCriteriaTransfer)->getIdentityProviders() as $identityProviderTransfer) {
            if ($identityProviderTransfer->getName() === $identityProvider) {
                return $this->createIdentityProvidersBackendResource($identityProviderTransfer);
            }
        }

        throw $this->exceptionFactory->createIdentityProviderNotFoundException();
    }

    /**
     * @return array<\Generated\Api\Backend\IdentityProvidersBackendResource>
     */
    protected function provideCollection(): array
    {
        $identityProvidersBackendResources = [];
        $identityProviderCollectionTransfer = $this->oauthBackendApiFacade->getIdentityProviderCollection(new IdentityProviderCriteriaTransfer());

        foreach ($identityProviderCollectionTransfer->getIdentityProviders() as $identityProviderTransfer) {
            $identityProvidersBackendResources[] = $this->createIdentityProvidersBackendResource($identityProviderTransfer);
        }

        return $identityProvidersBackendResources;
    }

    protected function createIdentityProvidersBackendResource(
        IdentityProviderTransfer $identityProviderTransfer
    ): IdentityProvidersBackendResource {
        return $this->serializer->denormalize(
            [
                IdentityProviderTransfer::NAME => $identityProviderTransfer->getName(),
                IdentityProviderTransfer::LINK_TEXT => $identityProviderTransfer->getLinkText(),
            ],
            IdentityProvidersBackendResource::class,
        );
    }
}
