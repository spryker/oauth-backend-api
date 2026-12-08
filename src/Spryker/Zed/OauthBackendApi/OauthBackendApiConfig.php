<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace Spryker\Zed\OauthBackendApi;

use Spryker\Zed\Kernel\AbstractBundleConfig;

class OauthBackendApiConfig extends AbstractBundleConfig
{
    /**
     * @uses \Spryker\Zed\Oauth\OauthConfig::GRANT_TYPE_IDENTITY_PROVIDER
     */
    public const string GRANT_TYPE_IDENTITY_PROVIDER = 'identity_provider';

    /**
     * @uses \Spryker\Glue\GlueBackendApiApplication\Plugin\GlueApplication\ApplicationIdentifierRequestBuilderPlugin::GLUE_BACKEND_API_APPLICATION
     */
    public const string GLUE_BACKEND_API_APPLICATION = 'GLUE_BACKEND_API_APPLICATION';
}
