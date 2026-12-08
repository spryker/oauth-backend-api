<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Glue\OauthBackendApi\Api\Backend\Logger;

use Generated\Shared\Transfer\AuditLoggerConfigCriteriaTransfer;
use Spryker\Shared\Log\AuditLoggerTrait;

class IdentityProviderAuditLogger implements IdentityProviderAuditLoggerInterface
{
    use AuditLoggerTrait;

    /**
     * @uses \Spryker\Shared\Log\LogConfig::AUDIT_LOGGER_CHANNEL_NAME_SECURITY
     */
    protected const string AUDIT_LOGGER_CHANNEL_NAME_SECURITY = 'security';

    /**
     * @uses \Spryker\Shared\Log\Handler\TagFilterBufferedStreamHandler::RECORD_KEY_CONTEXT_TAGS
     */
    protected const string AUDIT_LOGGER_RECORD_KEY_CONTEXT_TAGS = 'tags';

    protected const string AUDIT_LOGGER_RECORD_KEY_IDENTITY_PROVIDER = 'identity_provider';

    protected const string AUDIT_LOGGER_ACTION_SUCCESSFUL_LOGIN = 'Successful Login';

    protected const string AUDIT_LOGGER_ACTION_FAILED_LOGIN = 'Failed Login';

    protected const string AUDIT_LOGGER_TAG_SUCCESSFUL_LOGIN = 'successful_login';

    protected const string AUDIT_LOGGER_TAG_FAILED_LOGIN = 'failed_login';

    public function addSuccessfulLoginAuditLog(string $identityProvider): void
    {
        $this->addLoginAuditLog(static::AUDIT_LOGGER_ACTION_SUCCESSFUL_LOGIN, static::AUDIT_LOGGER_TAG_SUCCESSFUL_LOGIN, $identityProvider);
    }

    public function addFailedLoginAuditLog(string $identityProvider): void
    {
        $this->addLoginAuditLog(static::AUDIT_LOGGER_ACTION_FAILED_LOGIN, static::AUDIT_LOGGER_TAG_FAILED_LOGIN, $identityProvider);
    }

    protected function addLoginAuditLog(string $action, string $tag, string $identityProvider): void
    {
        $this->getAuditLogger(
            (new AuditLoggerConfigCriteriaTransfer())->setChannelName(static::AUDIT_LOGGER_CHANNEL_NAME_SECURITY),
        )->info($action, [
            static::AUDIT_LOGGER_RECORD_KEY_CONTEXT_TAGS => [$tag],
            static::AUDIT_LOGGER_RECORD_KEY_IDENTITY_PROVIDER => $identityProvider,
        ]);
    }
}
