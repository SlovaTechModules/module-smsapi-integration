<?php
/**
 * Slova_Smsapi
 * Copyright © Slova. All rights reserved.
 */

declare(strict_types=1);

namespace Slova\Smsapi\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Sales\Model\Order;
use Slova\Smsapi\Model\OrderSms\StatusBeforeSave;

/**
 * Keeps the status an order had before it is saved, to see afterwards whether it changed.
 */
class RememberStatus implements ObserverInterface
{
    /**
     * @param StatusBeforeSave $statusBeforeSave
     */
    public function __construct(private readonly StatusBeforeSave $statusBeforeSave)
    {
    }

    /**
     * @inheritdoc
     */
    public function execute(Observer $observer): void
    {
        $order = $observer->getEvent()->getData('order');
        if ($order instanceof Order) {
            $this->statusBeforeSave->remember($order);
        }
    }
}
