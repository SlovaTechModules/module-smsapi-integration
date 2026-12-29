<?php
/**
 * Slova_Smsapi
 * Copyright © Slova. All rights reserved.
 */

declare(strict_types=1);

namespace Slova\Smsapi\Model\OrderSms;

use Magento\Sales\Model\Order;
use Magento\Sales\Model\ResourceModel\Order\Shipment\Track\CollectionFactory;

/**
 * Turns a text with placeholders into the SMS for one order.
 */
class Text
{
    public const PLACEHOLDERS = [
        'order_number', 'first_name', 'last_name', 'total', 'status', 'store', 'tracking', 'carrier', 'tracking_number',
    ];

    private const MAX_NAME_LENGTH = 30;

    /**
     * @param CollectionFactory $trackCollectionFactory
     */
    public function __construct(private readonly CollectionFactory $trackCollectionFactory)
    {
    }

    /**
     * The text sent when the merchant wrote none, in the language of the current store view.
     *
     * @param string $event
     * @return string
     */
    public function getStandard(string $event): string
    {
        return match ($event) {
            Outbox::NEW_ORDER => (string) __('Thank you for your order no. {order_number}, total {total}. {store}'),
            Outbox::SHIPMENT => (string) __('Your order no. {order_number} from {store} is on its way. {tracking}'),
            default => '',
        };
    }

    /**
     * Whether the text wants to say something about the parcel.
     *
     * @param string $text
     * @return bool
     */
    public function needsTracking(string $text): bool
    {
        return preg_match('/\{(tracking|carrier|tracking_number)\}/', $text) === 1;
    }

    /**
     * Names in braces that are not placeholders: spelling mistakes, and the double braces of Magento's emails.
     *
     * @param string $text
     * @return string[]
     */
    public function getUnknownPlaceholders(string $text): array
    {
        preg_match_all('/\{+[\w .-]*\}+/u', $text, $found);
        $valid = array_map(static fn (string $name): string => '{' . $name . '}', self::PLACEHOLDERS);

        return array_values(array_unique(array_diff($found[0], $valid)));
    }

    /**
     * Fill in the placeholders. The store view of the order must be the current one.
     *
     * @param string $text
     * @param Order $order
     * @param array $tracks Carrier and number of each
     * @return string
     */
    public function render(string $text, Order $order, array $tracks): string
    {
        $address = $order->getShippingAddress() ?: $order->getBillingAddress();
        $values = [
            '{order_number}' => (string) $order->getIncrementId(),
            '{first_name}' => $this->cleanName((string) ($order->getCustomerFirstname() ?: $address?->getFirstname())),
            '{last_name}' => $this->cleanName((string) ($order->getCustomerLastname() ?: $address?->getLastname())),
            '{total}' => (string) $order->formatPriceTxt($order->getGrandTotal()),
            '{status}' => (string) $order->getFrontendStatusLabel(),
            '{store}' => (string) $order->getStore()->getFrontendName(),
            '{tracking}' => implode(', ', array_map(
                static fn (array $track): string => ltrim($track['carrier'] . ' ' . $track['number']),
                $tracks
            )),
            '{carrier}' => implode(', ', array_unique(array_filter(array_column($tracks, 'carrier')))),
            '{tracking_number}' => implode(', ', array_column($tracks, 'number')),
        ];

        // A placeholder with nothing in it leaves two spaces behind.
        return trim((string) preg_replace('/ {2,}/', ' ', strtr($text, $values)));
    }

    /**
     * The tracking numbers of a shipment, or of the whole order.
     *
     * @param int $orderId
     * @param int|null $shipmentId
     * @return array<int, array{carrier: string, number: string}>
     */
    public function getTracks(int $orderId, ?int $shipmentId): array
    {
        $collection = $this->trackCollectionFactory->create()->setOrderFilter($orderId);
        if ($shipmentId !== null) {
            $collection->setShipmentFilter($shipmentId);
        }

        $tracks = [];
        foreach ($collection->setOrder('entity_id', 'ASC') as $track) {
            $number = trim((string) $track->getTrackNumber());
            if ($number !== '') {
                $tracks[] = ['carrier' => trim((string) $track->getTitle()), 'number' => $number];
            }
        }

        return $tracks;
    }

    /**
     * Only what a name is made of.
     *
     * Anybody can order with somebody else's phone number, and a web address typed as a name must not reach it.
     *
     * @param string $name
     * @return string
     */
    private function cleanName(string $name): string
    {
        $name = (string) preg_replace("/[^\p{L}\p{M} '’-]+/u", '', $name);

        return trim(mb_substr($name, 0, self::MAX_NAME_LENGTH));
    }
}
