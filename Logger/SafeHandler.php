<?php
/**
 * Slova_Smsapi
 * Copyright © Slova. All rights reserved.
 */

declare(strict_types=1);

namespace Slova\Smsapi\Logger;

use Magento\Framework\Logger\Handler\Base;
use Monolog\LogRecord;

/**
 * The handler of var/log/slova_smsapi.log: a log line that cannot be written is dropped.
 *
 * Messages leave from the store's own requests, such as a login or an order. A log file the web server cannot
 * write (created by a CLI command run as another user, a full disk) must not break those, so a failed write is
 * dropped and reported once per request to PHP's error log.
 */
class SafeHandler extends Base
{
    /**
     * @var bool Whether this request already reported a failed write.
     */
    private bool $reported = false;

    /**
     * Write the record; never throws.
     *
     * @param LogRecord $record
     * @return void
     */
    protected function write(LogRecord $record): void
    {
        try {
            parent::write($record);
        } catch (\Throwable $e) {
            if (!$this->reported) {
                $this->reported = true;
                // phpcs:ignore Magento2.Functions.DiscouragedFunction -- the log itself is what failed
                error_log('Slova_Smsapi could not write its log: ' . $e->getMessage());
            }
        }
    }

    /**
     * Report again in the next request of a long-running process.
     *
     * @return void
     */
    public function _resetState(): void
    {
        parent::_resetState();
        $this->reported = false;
    }
}
