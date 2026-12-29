<?php
/**
 * Slova_Smsapi
 * Copyright © Slova. All rights reserved.
 */

declare(strict_types=1);

namespace Slova\Smsapi\Observer;

use Magento\Framework\DB\Adapter\DeadlockException;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Sales\Model\Order;
use Psr\Log\LoggerInterface;
use Slova\Smsapi\Model\OrderSms\Outbox;
use Slova\Smsapi\Model\OrderSms\Settings;
use Slova\Smsapi\Model\OrderSms\StatusBeforeSave;

/**
 * Writes down the SMS of a status change, whoever made it: a button, an invoice, a payment, another module.
 *
 * Runs in the transaction that saves the order.
 */
class QueueStatusSms implements ObserverInterface
{
    /**
     * @param StatusBeforeSave $statusBeforeSave
     * @param Settings $settings
     * @param Outbox $outbox
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly StatusBeforeSave $statusBeforeSave,
        private readonly Settings $settings,
        private readonly Outbox $outbox,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @inheritdoc
     *
     * @throws DeadlockException the database has already undone the whole save: whoever makes it must know
     */
    public function execute(Observer $observer): void
    {
        $order = $observer->getEvent()->getData('order');
        if (!$order instanceof Order) {
            return;
        }
        // An order that is just being placed had no status: its customer gets the SMS about the new order.
        $before = $this->statusBeforeSave->get($order);
        $status = (string) $order->getStatus();
        if ($before === '' || $status === $before) {
            return;
        }

        try {
            if ($this->settings->allows($order, Outbox::STATUS, $status)) {
                $this->outbox->add((int) $order->getEntityId(), Outbox::STATUS, $status);
            }
        } catch (DeadlockException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $this->logger->critical($e);
        }
    }
}
