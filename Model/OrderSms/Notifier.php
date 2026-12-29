<?php
/**
 * Slova_Smsapi
 * Copyright © Slova. All rights reserved.
 */

declare(strict_types=1);

namespace Slova\Smsapi\Model\OrderSms;

use Magento\Framework\App\Area;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\OrderFactory;
use Magento\Sales\Model\ResourceModel\Order as OrderResource;
use Magento\Store\Model\App\Emulation;
use Psr\Log\LoggerInterface;
use Slova\Smsapi\Api\Data\SmsResultInterface;
use Slova\Smsapi\Api\SmsSenderInterface;
use Slova\Smsapi\Model\ApiException;
use Slova\Smsapi\Model\Config;

/**
 * Sends the SMS that wait in the outbox.
 */
class Notifier
{
    private const LIMIT = 100;

    /**
     * Seconds one run may take, so that the other cron jobs do not wait.
     */
    private const TIME_LIMIT = 45;

    /**
     * Seconds until the next try, after each failed one. Together less than a day: no credit left is often noticed
     * the next morning, and a day later the SMS is no news any more.
     */
    private const RETRY_AFTER = [300, 900, 3600, 10800, 21600, 43200];

    /**
     * SMSAPI's errors about this very message: another try would end the same.
     */
    private const FINAL_ERRORS = ['invalid_phone', '11', '12', '13', '57', '59', '94', '98', '112'];

    /**
     * Couriers often give the tracking number a little after the shipment was made: look again every 5 minutes, and
     * after an hour send the SMS without it.
     */
    private const TRACKING_CHECK = 300;
    private const TRACKING_WAIT = 3600;

    /**
     * @param Outbox $outbox
     * @param Settings $settings
     * @param Text $text
     * @param HistoryNote $historyNote
     * @param SmsSenderInterface $smsSender
     * @param Config $config
     * @param OrderFactory $orderFactory
     * @param OrderResource $orderResource
     * @param Emulation $emulation
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly Outbox $outbox,
        private readonly Settings $settings,
        private readonly Text $text,
        private readonly HistoryNote $historyNote,
        private readonly SmsSenderInterface $smsSender,
        private readonly Config $config,
        private readonly OrderFactory $orderFactory,
        private readonly OrderResource $orderResource,
        private readonly Emulation $emulation,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Send what is due.
     *
     * @return void
     */
    public function sendDue(): void
    {
        $end = time() + self::TIME_LIMIT;
        foreach ($this->outbox->takeDue(self::LIMIT) as $row) {
            // When SMSAPI does not answer, the others would only wait for the same.
            if (time() >= $end || !$this->process($row)) {
                return;
            }
        }
    }

    /**
     * One SMS, whatever happens to it.
     *
     * @param array<string,string> $row
     * @return bool Whether SMSAPI can be reached
     */
    private function process(array $row): bool
    {
        $id = (int) $row['entity_id'];
        if (!$this->outbox->claim($id)) {
            return true;
        }

        $order = $this->orderFactory->create();
        try {
            $this->orderResource->load($order, (int) $row['order_id']);
            $reason = $this->getSkipReason($order, $row);
            if ($reason !== '') {
                $this->outbox->finish($id, Outbox::SKIPPED, $reason);

                return true;
            }
            $text = $this->getText($order, $row);
            if ($text === null) {
                $this->outbox->postpone($id, self::TRACKING_CHECK, 'Waits for the tracking number.');

                return true;
            }
            $address = $this->getAddress($order);
            $result = $this->smsSender->send(
                (string) $address?->getTelephone(),
                $text,
                (int) $order->getStoreId(),
                $address?->getCountryId(),
                $row['message_id']
            );
        } catch (\Throwable $e) {
            // The SMS did not leave: send() itself never throws.
            $this->logger->critical($e);
            $this->failed($row, $order, 'internal', $e->getMessage());

            return true;
        }

        return $this->conclude($row, $order, $text, $result);
    }

    /**
     * Write down the answer of SMSAPI.
     *
     * @param array<string,string> $row
     * @param Order $order
     * @param string $text
     * @param SmsResultInterface $result
     * @return bool Whether SMSAPI can be reached
     */
    private function conclude(array $row, Order $order, string $text, SmsResultInterface $result): bool
    {
        if ($result->isSent()) {
            // The SMS has left: whatever happens from here on, it is not sent again.
            $this->outbox->finish((int) $row['entity_id'], Outbox::SENT);
            $this->historyNote->sent($order, $text, $this->config->isTestMode((int) $order->getStoreId()));

            return true;
        }
        $this->failed($row, $order, (string) $result->getErrorCode(), (string) $result->getErrorMessage());

        return $result->getErrorCode() !== ApiException::CONNECTION;
    }

    /**
     * Leave a failed SMS for the next try, or give it up.
     *
     * @param array<string,string> $row
     * @param Order $order
     * @param string $code
     * @param string $reason
     * @return void
     */
    private function failed(array $row, Order $order, string $code, string $reason): void
    {
        $wait = in_array($code, self::FINAL_ERRORS, true) ? null : self::RETRY_AFTER[(int) $row['attempts']] ?? null;
        if ($wait !== null) {
            $this->outbox->retry((int) $row['entity_id'], $wait, $reason, $code !== ApiException::CONNECTION);

            return;
        }
        $this->outbox->finish((int) $row['entity_id'], Outbox::FAILED, $reason);
        $this->historyNote->failed($order, $reason);
    }

    /**
     * Why an SMS is not worth sending any more. Empty when it is.
     *
     * @param Order $order
     * @param array<string,string> $row
     * @return string
     */
    private function getSkipReason(Order $order, array $row): string
    {
        return match (true) {
            !$order->getEntityId() => 'The order no longer exists.',
            !$this->settings->allows($order, $row['event'], $row['reference']) => 'This SMS is switched off.',
            $row['event'] === Outbox::STATUS && $order->getStatus() !== $row['reference']
                => 'The order has another status by now.',
            $row['event'] === Outbox::NEW_ORDER && $order->isCanceled() => 'The order was canceled.',
            default => '',
        };
    }

    /**
     * The finished text; null while it has to wait for the tracking number.
     *
     * @param Order $order
     * @param array<string,string> $row
     * @return string|null
     */
    private function getText(Order $order, array $row): ?string
    {
        $storeId = (int) $order->getStoreId();
        $this->emulation->startEnvironmentEmulation($storeId, Area::AREA_FRONTEND, true);
        try {
            $text = $this->settings->getText($row['event'], $row['reference'], $storeId)
                ?: $this->text->getStandard($row['event']);
            $isShipment = $row['event'] === Outbox::SHIPMENT;
            $tracks = $this->text->needsTracking($text)
                ? $this->text->getTracks((int) $order->getEntityId(), $isShipment ? (int) $row['reference'] : null)
                : [];
            $age = time() - (int) strtotime($row['created_at'] . ' UTC');
            if ($isShipment && !$tracks && $age < self::TRACKING_WAIT && $this->text->needsTracking($text)) {
                return null;
            }

            return $this->text->render($text, $order, $tracks);
        } finally {
            $this->emulation->stopEnvironmentEmulation();
        }
    }

    /**
     * The address with the customer's phone number: with store pickup, the shipping address is the one of the shop.
     *
     * @param Order $order
     * @return Order\Address|null
     */
    private function getAddress(Order $order): ?Order\Address
    {
        $shipping = $this->settings->isStorePickup($order) ? null : $order->getShippingAddress();

        return $shipping && trim((string) $shipping->getTelephone()) !== '' ? $shipping : $order->getBillingAddress();
    }
}
