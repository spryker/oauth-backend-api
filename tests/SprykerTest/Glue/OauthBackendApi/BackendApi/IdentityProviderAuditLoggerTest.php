<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerTest\Glue\OauthBackendApi\BackendApi;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\AuditLoggerConfigCriteriaTransfer;
use Psr\Log\AbstractLogger;
use Psr\Log\LoggerInterface;
use Spryker\Glue\OauthBackendApi\Api\Backend\Logger\IdentityProviderAuditLogger;
use Stringable;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Glue
 * @group OauthBackendApi
 * @group BackendApi
 * @group IdentityProviderAuditLoggerTest
 * Add your own group annotations below this line
 */
class IdentityProviderAuditLoggerTest extends Unit
{
    protected const string IDENTITY_PROVIDER = 'sso_backend_api_keycloak';

    protected const string CHANNEL_SECURITY = 'security';

    /**
     * @var list<array{string|null, string, array<string, mixed>}>
     */
    protected array $records = [];

    public function testGivenASuccessfulSignInWhenLoggingThenTheSecurityChannelGetsTheSuccessfulLoginActionAndTagOfPostToken(): void
    {
        // Act
        $this->createAuditLogger()->addSuccessfulLoginAuditLog(static::IDENTITY_PROVIDER);

        // Assert
        $this->assertSame([[
            static::CHANNEL_SECURITY,
            'Successful Login',
            ['tags' => ['successful_login'], 'identity_provider' => static::IDENTITY_PROVIDER],
        ]], $this->records);
    }

    public function testGivenAFailedSignInWhenLoggingThenTheRecordHoldsTheIdentityProviderOnly(): void
    {
        // Act
        $this->createAuditLogger()->addFailedLoginAuditLog(static::IDENTITY_PROVIDER);

        // Assert
        $this->assertSame([[
            static::CHANNEL_SECURITY,
            'Failed Login',
            ['tags' => ['failed_login'], 'identity_provider' => static::IDENTITY_PROVIDER],
        ]], $this->records);
    }

    protected function createAuditLogger(): IdentityProviderAuditLogger
    {
        $this->records = [];
        $records = &$this->records;

        return new class ($records) extends IdentityProviderAuditLogger {
            /**
             * @param list<array{string|null, string, array<string, mixed>}> $records
             */
            public function __construct(protected array &$records)
            {
            }

            protected function getAuditLogger(AuditLoggerConfigCriteriaTransfer $auditLoggerConfigCriteriaTransfer): LoggerInterface
            {
                $records = &$this->records;
                $channelName = $auditLoggerConfigCriteriaTransfer->getChannelName();

                return new class ($records, $channelName) extends AbstractLogger {
                    /**
                     * @param list<array{string|null, string, array<string, mixed>}> $records
                     */
                    public function __construct(protected array &$records, protected ?string $channelName)
                    {
                    }

                    /**
                     * @param mixed $level
                     * @param array<string, mixed> $context
                     */
                    public function log($level, string|Stringable $message, array $context = []): void
                    {
                        $this->records[] = [$this->channelName, (string)$message, $context];
                    }
                };
            }
        };
    }
}
