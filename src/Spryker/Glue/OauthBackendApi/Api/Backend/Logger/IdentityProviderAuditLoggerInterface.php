<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Glue\OauthBackendApi\Api\Backend\Logger;

interface IdentityProviderAuditLoggerInterface
{
    public function addSuccessfulLoginAuditLog(string $identityProvider): void;

    public function addFailedLoginAuditLog(string $identityProvider): void;
}
