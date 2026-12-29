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
use Magento\Sales\Model\Order\Shipment;
use Psr\Log\LoggerInterface;
use Slova\Smsapi\Model\OrderSms\Outbox;
use Slova\Smsapi\Model\OrderSms\Settings;

/**
 * Writes down the SMS of a new shipment. Runs in the transaction that saves it.
 */
class QueueShipmentSms implements ObserverInterface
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
     * @inheritdoc
     *
     * @throws DeadlockException the database has already undone the whole save: whoever makes it must know
     */
    public function execute(Observer $observer): void
    {
        $shipment = $observer->getEvent()->getData('shipment');
        // Only a shipment that was loaded has original data. isObjectNew() already says no at this point.
        if (!$shipment instanceof Shipment || $shipment->getOrigData('entity_id')) {
            return;
        }

        try {
            $order = $shipment->getOrder();
            if ($this->settings->allows($order, Outbox::SHIPMENT)) {
                $this->outbox->add(
                    (int) $order->getEntityId(),
                    Outbox::SHIPMENT,
                    (string) $shipment->getEntityId()
                );
            }
        } catch (DeadlockException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $this->logger->critical($e);
        }
    }
}
