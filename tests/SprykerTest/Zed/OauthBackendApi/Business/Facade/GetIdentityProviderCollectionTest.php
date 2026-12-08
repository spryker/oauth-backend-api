<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\OauthBackendApi\Business\Facade;

use ArrayObject;
use Codeception\Test\Unit;
use Generated\Shared\Transfer\IdentityProviderConditionsTransfer;
use Generated\Shared\Transfer\IdentityProviderCriteriaTransfer;
use Generated\Shared\Transfer\IdentityProviderTransfer;
use SprykerTest\Zed\OauthBackendApi\OauthBackendApiBusinessTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group OauthBackendApi
 * @group Business
 * @group Facade
 * @group GetIdentityProviderCollectionTest
 * Add your own group annotations below this line
 */
class GetIdentityProviderCollectionTest extends Unit
{
    protected OauthBackendApiBusinessTester $tester;

    protected function _before(): void
    {
        parent::_before();

        $this->tester->haveUserIdentityProviderPlugins([
            $this->tester->createUserIdentityProviderPlugin([$this->tester->createIdentityProviderTransfer('sso_backend_api_keycloak')]),
            $this->tester->createUserIdentityProviderPlugin([
                $this->tester->createIdentityProviderTransfer('sso_backend_api_entra'),
                $this->tester->createIdentityProviderTransfer('sso_backend_api_google'),
            ]),
        ]);
    }

    public function testGivenNoPluginWhenGettingTheCollectionThenItIsEmpty(): void
    {
        // Arrange
        $this->tester->haveUserIdentityProviderPlugins([]);

        // Act
        $identityProviderCollectionTransfer = $this->tester->getFacade()->getIdentityProviderCollection(new IdentityProviderCriteriaTransfer());

        // Assert
        $this->assertCount(0, $identityProviderCollectionTransfer->getIdentityProviders());
    }

    public function testGivenTwoPluginsWhenGettingTheCollectionThenTheProvidersOfBothAreReturnedInPluginOrder(): void
    {
        // Act
        $identityProviderCollectionTransfer = $this->tester->getFacade()->getIdentityProviderCollection(new IdentityProviderCriteriaTransfer());

        // Assert
        $this->assertSame(
            ['sso_backend_api_keycloak', 'sso_backend_api_entra', 'sso_backend_api_google'],
            $this->getNames($identityProviderCollectionTransfer->getIdentityProviders()),
        );
    }

    public function testGivenANameWhenGettingTheCollectionThenOnlyThatProviderIsReturned(): void
    {
        // Arrange
        $identityProviderCriteriaTransfer = (new IdentityProviderCriteriaTransfer())
            ->setIdentityProviderConditions((new IdentityProviderConditionsTransfer())->addName('sso_backend_api_entra'));

        // Act
        $identityProviderCollectionTransfer = $this->tester->getFacade()->getIdentityProviderCollection($identityProviderCriteriaTransfer);

        // Assert
        $this->assertSame(['sso_backend_api_entra'], $this->getNames($identityProviderCollectionTransfer->getIdentityProviders()));
    }

    public function testGivenAPluginListWithStringKeysWhenGettingTheCollectionThenItsProvidersAreReturned(): void
    {
        // Arrange
        $this->tester->haveUserIdentityProviderPlugins([
            $this->tester->createUserIdentityProviderPlugin(['keycloak' => $this->tester->createIdentityProviderTransfer('sso_backend_api_keycloak')]),
        ]);

        // Act
        $identityProviderCollectionTransfer = $this->tester->getFacade()->getIdentityProviderCollection(new IdentityProviderCriteriaTransfer());

        // Assert
        $this->assertSame(['sso_backend_api_keycloak'], $this->getNames($identityProviderCollectionTransfer->getIdentityProviders()));
    }

    public function testGivenANameNoPluginListsWhenGettingTheCollectionThenItIsEmpty(): void
    {
        // Arrange
        $identityProviderCriteriaTransfer = (new IdentityProviderCriteriaTransfer())
            ->setIdentityProviderConditions((new IdentityProviderConditionsTransfer())->addName('sso_api_keycloak'));

        // Act
        $identityProviderCollectionTransfer = $this->tester->getFacade()->getIdentityProviderCollection($identityProviderCriteriaTransfer);

        // Assert
        $this->assertCount(0, $identityProviderCollectionTransfer->getIdentityProviders());
    }

    /**
     * @param \ArrayObject<int, \Generated\Shared\Transfer\IdentityProviderTransfer> $identityProviderTransfers
     *
     * @return list<string|null>
     */
    protected function getNames(ArrayObject $identityProviderTransfers): array
    {
        return array_values(array_map(
            static fn (IdentityProviderTransfer $identityProviderTransfer): ?string => $identityProviderTransfer->getName(),
            $identityProviderTransfers->getArrayCopy(),
        ));
    }
}
