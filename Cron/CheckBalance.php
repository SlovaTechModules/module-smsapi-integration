<?php
/**
 * Slova_Smsapi
 * Copyright © Slova. All rights reserved.
 */

declare(strict_types=1);

namespace Slova\Smsapi\Cron;

use Slova\Smsapi\Model\BalanceAlert;

/**
 * Every morning: is there enough credit left?
 */
class CheckBalance
{
    /**
     * @param BalanceAlert $balanceAlert
     */
    public function __construct(private readonly BalanceAlert $balanceAlert)
    {
    }

    /**
     * Run the check.
     *
     * @return void
     */
    public function execute(): void
    {
        $this->balanceAlert->check();
    }
}
