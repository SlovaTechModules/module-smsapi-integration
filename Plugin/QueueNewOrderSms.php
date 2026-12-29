<?php
/**
 * Slova_Smsapi
 * Copyright © Slova. All rights reserved.
 */

declare(strict_types=1);

namespace Slova\Smsapi\Plugin;

use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Email\Sender\OrderSender;
use Psr\Log\LoggerInterface;
use Slova\Smsapi\Model\OrderSms\Outbox;
use Slova\Smsapi\Model\OrderSms\Settings;

/**
 * Writes down the SMS of a new order at the moment Magento confirms the order by email.
 *
 * That is when the order really counts: with an online payment it is after the payment, not when the customer leaves
 * for the bank, and an order that must stay silent (made in the admin without a confirmation, or brought from a
 * marketplace) gets neither. It works the same when the order emails are switched off.
 */
class QueueNewOrderSms
{
    /**
     * @param Settings $settings
     * @param Outbox $outbox
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly Settings $settings,
        private readonly Outbox $outbox,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Before the email, so that a mail server that does not work does not stop the SMS.
     *
     * @param OrderSender $subject
     * @param Order $order
     * @return void
     *
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function beforeSend(OrderSender $subject, Order $order): void
    {
        try {
            // An order that already had its email is only getting it once more, from the button in the admin.
            if (!$order->getEmailSent() && $this->settings->allows($order, Outbox::NEW_ORDER)) {
                $this->outbox->add((int) $order->getEntityId(), Outbox::NEW_ORDER);
            }
        } catch (\Throwable $e) {
            $this->logger->critical($e);
        }
    }
}
