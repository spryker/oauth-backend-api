<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerTest\Zed\OauthBackendApi;

use Codeception\Module;
use Codeception\TestInterface;
use Monolog\Handler\TestHandler;
use Monolog\Logger as MonologLogger;
use Spryker\Shared\Log\LoggerFactory;

/**
 * The business models log through the process-wide application logger, so a test handler is added to that logger
 * for one test and removed afterwards.
 */
class ApplicationLogRecordingHelper extends Module
{
    protected ?MonologLogger $recordingLogger = null;

    /**
     * @var list<\Monolog\Handler\HandlerInterface>
     */
    protected array $recordingLoggerHandlers = [];

    public function haveApplicationLogRecording(): TestHandler
    {
        $logger = LoggerFactory::getInstance();
        $this->assertInstanceOf(MonologLogger::class, $logger);

        $this->recordingLogger = $logger;
        $this->recordingLoggerHandlers = $logger->getHandlers();

        $testHandler = new TestHandler();
        $logger->pushHandler($testHandler);

        return $testHandler;
    }

    public function _after(TestInterface $test): void // phpcs:ignore SlevomatCodingStandard.Functions.UnusedParameter
    {
        $this->recordingLogger?->setHandlers($this->recordingLoggerHandlers);
        $this->recordingLogger = null;
    }
}
