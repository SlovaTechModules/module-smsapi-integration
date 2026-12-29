<?php
/**
 * Slova_Smsapi
 * Copyright © Slova. All rights reserved.
 */

declare(strict_types=1);

namespace Slova\Smsapi\Cron;

use Slova\Smsapi\Model\OrderSms\Notifier;

/**
 * Every minute: the SMS about orders that wait to be sent.
 */
class SendOrderSms
{
    /**
     * @param Notifier $notifier
     */
    public function __construct(private readonly Notifier $notifier)
    {
    }

    /**
     * Run the job.
     *
     * @return void
     */
    public function execute(): void
    {
        $this->notifier->sendDue();
    }
}
