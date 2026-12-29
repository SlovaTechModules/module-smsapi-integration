<?php
/**
 * Slova_Smsapi
 * Copyright © Slova. All rights reserved.
 */

declare(strict_types=1);

namespace Slova\Smsapi\Model\OrderSms;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Sales\Model\Order;
use Magento\Store\Model\ScopeInterface;
use Slova\Smsapi\Model\Config;

/**
 * Which SMS about orders the store sends, and with what text.
 */
class Settings
{
    private const XML_PATH = 'slova_smsapi/orders/';

    /**
     * Magento's store pickup: its shipment only says that the order is ready in the shop.
     */
    private const STORE_PICKUP = 'instore_pickup';

    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param Config $config
     * @param Json $json
     */
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly Config $config,
        private readonly Json $json
    ) {
    }

    /**
     * Whether the customer of this order gets an SMS about the event.
     *
     * @param Order $order
     * @param string $event
     * @param string $reference
     * @return bool
     */
    public function allows(Order $order, string $event, string $reference = ''): bool
    {
        $storeId = (int) $order->getStoreId();
        if (!$this->config->isEnabled($storeId)
            || !$this->flag('enabled', $storeId)
            || in_array((string) $order->getPayment()?->getMethod(), $this->getSilentPaymentMethods($storeId), true)
        ) {
            return false;
        }

        return match ($event) {
            Outbox::NEW_ORDER => $this->flag('new_order_enabled', $storeId),
            Outbox::SHIPMENT => $this->flag('shipment_enabled', $storeId) && !$this->isStorePickup($order),
            Outbox::STATUS => $this->getText($event, $reference, $storeId) !== '',
            default => false,
        };
    }

    /**
     * The merchant's own text; empty = the standard one.
     *
     * @param string $event
     * @param string $reference
     * @param int $storeId
     * @return string
     */
    public function getText(string $event, string $reference, int $storeId): string
    {
        if ($event !== Outbox::STATUS) {
            return $this->value($event . '_text', $storeId);
        }
        try {
            $rows = $this->json->unserialize($this->value('status_texts', $storeId) ?: '[]');
        } catch (\InvalidArgumentException) {
            return '';
        }
        foreach (is_array($rows) ? $rows : [] as $row) {
            if (($row['status'] ?? '') === $reference) {
                return trim((string) ($row['text'] ?? ''));
            }
        }

        return '';
    }

    /**
     * Whether the customer collects the order from the shop.
     *
     * @param Order $order
     * @return bool
     */
    public function isStorePickup(Order $order): bool
    {
        return (string) $order->getShippingMethod() === self::STORE_PICKUP;
    }

    /**
     * Payment methods whose orders get no SMS, e.g. those of a marketplace.
     *
     * @param int $storeId
     * @return string[]
     */
    private function getSilentPaymentMethods(int $storeId): array
    {
        return array_filter(explode(',', $this->value('silent_payment_methods', $storeId)));
    }

    /**
     * One text setting.
     *
     * @param string $field
     * @param int $storeId
     * @return string
     */
    private function value(string $field, int $storeId): string
    {
        return trim(
            (string) $this->scopeConfig->getValue(self::XML_PATH . $field, ScopeInterface::SCOPE_STORE, $storeId)
        );
    }

    /**
     * One yes/no setting.
     *
     * @param string $field
     * @param int $storeId
     * @return bool
     */
    private function flag(string $field, int $storeId): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH . $field, ScopeInterface::SCOPE_STORE, $storeId);
    }
}
