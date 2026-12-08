<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\OauthBackendApi\Business\AccessToken;

use Generated\Shared\Transfer\IdentityProviderAccessTokenRequestTransfer;
use Generated\Shared\Transfer\IdentityProviderAccessTokenResponseTransfer;

interface IdentityProviderAccessTokenCreatorInterface
{
    public function createAccessToken(
        IdentityProviderAccessTokenRequestTransfer $identityProviderAccessTokenRequestTransfer
    ): IdentityProviderAccessTokenResponseTransfer;
}
